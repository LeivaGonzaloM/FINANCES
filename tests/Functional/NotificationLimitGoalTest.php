<?php

namespace App\Tests\Functional;

use App\Entity\Account;
use App\Entity\Category;
use App\Entity\Notification;
use App\Entity\SavingsGoal;
use App\Entity\SpendingLimit;
use App\Entity\Transaction;
use App\Entity\User;
use App\Repository\NotificationRepository;
use App\Repository\SavingsGoalRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class NotificationLimitGoalTest extends DatabaseWebTestCase
{
    /**
     * @var list<RawMessage>
     */
    private array $sentEmails = [];

    protected function setUp(): void
    {
        parent::setUp();
        // El espía de Mailer vive en el container, así que no queremos que se reinicie.
        $this->client->disableReboot();
    }

    public function testContactFormSendsEmailAndNotifiesAdministrators(): void
    {
        $admin = $this->createUser('admin-contacto@example.com', ['ROLE_ADMIN']);
        $this->installMailerSpy();
        // El limitador vive en caché entre ejecuciones: se reinicia para que
        // la prueba no dependa del orden ni de corridas anteriores.
        static::getContainer()->get('limiter.contact_form')->create('127.0.0.1')->reset();

        $crawler = $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSame(4, $crawler->filter('#contactModal .apple-glass-input')->count());

        $form = $crawler->selectButton('Enviar mensaje')->form();
        $form['contact[nombre]'] = 'Ana Prueba';
        $form['contact[email]'] = 'ana@example.com';
        $form['contact[asunto]'] = 'Consulta de prueba';
        $form['contact[mensaje]'] = 'Hola, necesito información sobre el sistema. Gracias.';
        $this->client->submit($form);

        self::assertResponseRedirects('/');
        self::assertCount(2, $this->sentEmails);

        $subjects = array_map(
            static fn (RawMessage $message): string => $message instanceof Email ? (string) $message->getSubject() : '',
            $this->sentEmails,
        );
        self::assertContains('[FINANCE$] Contacto: Consulta de prueba', $subjects);
        self::assertContains('[Copia administrador] [FINANCE$] Contacto: Consulta de prueba', $subjects);

        $adminCopy = null;
        foreach ($this->sentEmails as $message) {
            if ($message instanceof Email && str_starts_with((string) $message->getSubject(), '[Copia administrador]')) {
                $adminCopy = $message;
                break;
            }
        }
        self::assertInstanceOf(Email::class, $adminCopy);
        self::assertNotNull($adminCopy->getTo()[0] ?? null);
        self::assertSame('admin-contacto@example.com', $adminCopy->getTo()[0]->getAddress());

        $repository = static::getContainer()->get(NotificationRepository::class);
        $notification = $repository->findOneBy([
            'user' => $admin,
            'tipo' => Notification::TYPE_CONTACT,
        ]);

        self::assertNotNull($notification);
        self::assertStringContainsString('ana@example.com', $notification->getMensaje());
        self::assertStringContainsString('Consulta de prueba', $notification->getMensaje());
        self::assertSame('ana@example.com', $notification->getDatos()['email'] ?? null);
    }

    public function testUserGetsNotificationsWhenCreatingLimitAndGoal(): void
    {
        $user = $this->createUser('alertas@example.com');
        $account = $this->createAccount($user, 'Efectivo');
        $category = $this->createCategory($user, 'Supermercado');
        $this->createTransaction($user, $account, $category, '200.00');
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/limites/nuevo');
        self::assertResponseIsSuccessful();
        $form = $crawler->selectButton('Guardar límite')->form();
        $form['spending_limit[nombre]'] = 'Tope mensual de supermercado';
        $form['spending_limit[periodo]'] = SpendingLimit::PERIOD_MONTH;
        $form['spending_limit[montoLimite]'] = '100.00';
        $form['spending_limit[category]'] = (string) $category->getId();
        $this->client->submit($form);

        self::assertResponseRedirects('/limites');

        $crawler = $this->client->request('GET', '/ahorros/nuevo');
        self::assertResponseIsSuccessful();
        $form = $crawler->selectButton('Guardar objetivo')->form();
        $form['savings_goal[nombre]'] = 'Viaje de verano';
        $form['savings_goal[icono]'] = 'bi bi-airplane';
        $form['savings_goal[montoObjetivo]'] = '500.00';
        $form['savings_goal[montoActual]'] = '600.00';
        $this->client->submit($form);

        self::assertResponseRedirects('/ahorros');

        $repository = static::getContainer()->get(NotificationRepository::class);
        $limitNotification = $repository->findOneBy([
            'user' => $user,
            'tipo' => Notification::TYPE_LIMIT,
        ]);
        $goalNotification = $repository->findOneBy([
            'user' => $user,
            'tipo' => Notification::TYPE_GOAL,
        ]);

        self::assertNotNull($limitNotification);
        self::assertStringContainsString('Tope mensual de supermercado', $limitNotification->getMensaje());
        self::assertNotNull($goalNotification);
        self::assertStringContainsString('Viaje de verano', $goalNotification->getMensaje());

        $crawler = $this->client->request('GET', '/notificaciones');
        self::assertResponseIsSuccessful();

        self::assertSame(1, $crawler->filter('.notification-heading-icon.bi-bell-fill')->count());
        self::assertStringContainsString('Límite de gasto superado', $crawler->html());
        self::assertStringContainsString('¡Objetivo alcanzado!', $crawler->html());
        self::assertStringContainsString('2 sin leer', $crawler->html());

        $crawler = $this->client->request('GET', '/notificaciones?filtro=limite');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Límite de gasto superado', $crawler->html());
        self::assertStringNotContainsString('¡Objetivo alcanzado!', $crawler->html());

        $crawler = $this->client->request('GET', '/notificaciones?filtro=ahorro');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('¡Objetivo alcanzado!', $crawler->html());
        self::assertStringNotContainsString('Límite de gasto superado', $crawler->html());

        $crawler = $this->client->request('GET', '/notificaciones?filtro=sin_leer');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Límite de gasto superado', $crawler->html());
        self::assertStringContainsString('¡Objetivo alcanzado!', $crawler->html());
    }

    public function testContributionCompletesGoalAndMarkAllReadWorks(): void
    {
        $user = $this->createUser('aporte@example.com');
        $goal = $this->createGoal($user, 'Fondo de emergencia', '100.00', '0.00');
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/ahorros');
        self::assertResponseIsSuccessful();
        $form = $crawler->filter('form[action$="/aportar"]')->form();
        $form['monto'] = '100.00';
        $this->client->submit($form);
        self::assertResponseRedirects('/ahorros');

        $saved = static::getContainer()->get(SavingsGoalRepository::class)->find($goal->getId());
        self::assertNotNull($saved);
        self::assertTrue($saved->isCompletada());
        self::assertSame('100.00', $saved->getMontoActual());

        $crawler = $this->client->request('GET', '/notificaciones');
        self::assertResponseIsSuccessful();
        $this->client->submit($crawler->filter('form[action$="/leer-todas"]')->form());
        self::assertResponseRedirects('/notificaciones');

        self::assertSame(0, static::getContainer()->get(NotificationRepository::class)->countUnread($user));
    }

    public function testLimitCanBePausedAndResumedFromTheList(): void
    {
        $user = $this->createUser('pausa@example.com');
        $limit = $this->createLimit($user, 'Tope de prueba');
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/limites');
        self::assertResponseIsSuccessful();
        $this->client->submit($crawler->filter('form[action$="/estado"]')->form());
        self::assertResponseRedirects('/limites');

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        $saved = $em->find(SpendingLimit::class, $limit->getId());
        self::assertNotNull($saved);
        self::assertFalse($saved->isActivo());

        $crawler = $this->client->request('GET', '/limites?estado=pausados');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Tope de prueba', $crawler->html());
        $this->client->submit($crawler->filter('form[action$="/estado"]')->form());
        self::assertResponseRedirects('/limites');

        $em->clear();
        $saved = $em->find(SpendingLimit::class, $limit->getId());
        self::assertNotNull($saved);
        self::assertTrue($saved->isActivo());
    }

    public function testGoalFiltersSeparatePendingAndCompletedGoals(): void
    {
        $user = $this->createUser('filtros-goal@example.com');
        $this->createGoal($user, 'Meta pendiente', '100.00', '10.00');
        $this->createGoal($user, 'Meta lograda', '50.00', '50.00');
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/ahorros?estado=completados');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Meta lograda', $crawler->html());
        self::assertStringNotContainsString('Meta pendiente', $crawler->html());

        $crawler = $this->client->request('GET', '/ahorros?estado=en_curso');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Meta pendiente', $crawler->html());
        self::assertStringNotContainsString('Meta lograda', $crawler->html());
    }

    public function testAnotherUsersLimitsGoalsAndNotificationsAreNotAccessible(): void
    {
        $owner = $this->createUser('dueno-plan@example.com');
        $other = $this->createUser('otro-plan@example.com');
        $limit = $this->createLimit($owner, 'Límite privado');
        $goal = $this->createGoal($owner, 'Objetivo privado', '50.00', '0.00');
        $this->createNotification($owner, 'Aviso privado');

        $this->client->loginUser($other);
        $this->client->request('GET', '/limites/'.$limit->getId().'/editar');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('GET', '/ahorros/'.$goal->getId().'/editar');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('POST', '/ahorros/'.$goal->getId().'/aportar', ['monto' => '10']);
        self::assertResponseStatusCodeSame(404);

        $crawler = $this->client->request('GET', '/notificaciones');
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('Aviso privado', $crawler->html());
        self::assertStringContainsString('No tenés notificaciones', $crawler->html());
    }

    public function testAdminBackendExposesNewEntitiesWithReadOnlyNotifications(): void
    {
        $admin = $this->createUser('backend-admin@example.com', ['ROLE_ADMIN']);
        $this->client->loginUser($admin);

        $crawler = $this->client->request('GET', '/admin');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Límites de gasto', $crawler->html());
        self::assertStringContainsString('Objetivos de ahorro', $crawler->html());
        self::assertStringContainsString('Notificaciones', $crawler->html());

        $crawler = $this->client->request('GET', '/admin/notification');
        self::assertResponseIsSuccessful();
        self::assertSame(0, $crawler->filter('a[href$="/admin/notification/new"]')->count());
    }

    public function testAdminIndexesShowHumanReadableNamesInsteadOfIds(): void
    {
        $admin = $this->createUser('admin-etiquetas@example.com', ['ROLE_ADMIN']);
        $account = $this->createAccount($admin, 'Cuenta legible');
        $category = $this->createCategory($admin, 'Categoría legible');
        $this->createTransaction($admin, $account, $category, '75.00');
        $this->createLimit($admin, 'Límite legible');
        $this->createGoal($admin, 'Objetivo legible', '100.00', '10.00');
        $this->createNotification($admin, 'Aviso legible');

        $this->client->loginUser($admin);

        $expected = [
            '/admin/account' => 'Cuenta legible',
            '/admin/category' => 'Categoría legible',
            '/admin/transaction' => 'Cuenta legible',
            '/admin/spending-limit' => 'Límite legible',
            '/admin/savings-goal' => 'Objetivo legible',
            '/admin/notification' => 'Aviso legible',
        ];

        foreach ($expected as $url => $text) {
            $crawler = $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
            self::assertStringContainsString($text, $crawler->html(), $url);
            self::assertDoesNotMatchRegularExpression(
                '/\b(Usuario|Cuenta|Categoría|Límite|Objetivo|Notificación) #\d+/u',
                $crawler->html(),
                sprintf('La pantalla %s debe mostrar nombres legibles.', $url),
            );
        }

        $crawler = $this->client->request('GET', '/admin/transaction');
        self::assertStringContainsString('admin-etiquetas@example.com', $crawler->html());
    }

    private function installMailerSpy(): void
    {
        $this->sentEmails = [];
        $mailer = $this->createStub(MailerInterface::class);
        $mailer->method('send')->willReturnCallback(function (RawMessage $message): void {
            $this->sentEmails[] = $message;
        });

        static::getContainer()->set('mailer.mailer', $mailer);
    }

    private function createUser(string $email, array $roles = ['ROLE_USER']): User
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail($email);
        $user->setUsername($email);
        $user->setRoles($roles);
        $user->setIsActive(true);
        $user->setCreatedAt(new \DateTimeImmutable());
        $user->setPassword($hasher->hashPassword($user, 'ClaveSegura123!'));

        $em->persist($user);
        $em->flush();

        return $user;
    }

    private function createAccount(User $user, string $nombre): Account
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $account = new Account();
        $account->setNombre($nombre);
        $account->setTipo('efectivo');
        $account->setMoneda('ARS');
        $account->setSaldoInicial('0.00');
        $account->setUser($user);

        $em->persist($account);
        $em->flush();

        return $account;
    }

    private function createCategory(User $user, string $nombre): Category
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $category = new Category();
        $category->setNombre($nombre);
        $category->setTipo('gasto');
        $category->setColorHex('#d4af37');
        $category->setIcono('bi bi-cart3');
        $category->setUser($user);

        $em->persist($category);
        $em->flush();

        return $category;
    }

    private function createTransaction(User $user, Account $account, Category $category, string $monto): Transaction
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $transaction = new Transaction();
        $transaction->setUser($user);
        $transaction->setAccount($account);
        $transaction->setCategory($category);
        $transaction->setTipo('gasto');
        $transaction->setMonto($monto);
        $transaction->setDescripcion('Compra de prueba');
        $transaction->setFecha(new \DateTime('today 12:00'));
        $transaction->setSincronizado(true);

        $em->persist($transaction);
        $em->flush();

        return $transaction;
    }

    private function createLimit(User $user, string $nombre): SpendingLimit
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $limit = new SpendingLimit();
        $limit->setUser($user);
        $limit->setNombre($nombre);
        $limit->setPeriodo(SpendingLimit::PERIOD_MONTH);
        $limit->setMontoLimite('100.00');

        $em->persist($limit);
        $em->flush();

        return $limit;
    }

    private function createGoal(User $user, string $nombre, string $objetivo, string $actual): SavingsGoal
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $goal = new SavingsGoal();
        $goal->setUser($user);
        $goal->setNombre($nombre);
        $goal->setMontoObjetivo($objetivo);
        $goal->setMontoActual($actual);

        $em->persist($goal);
        $em->flush();

        return $goal;
    }

    private function createNotification(User $user, string $titulo): Notification
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $notification = new Notification();
        $notification->setUser($user);
        $notification->setTipo('sistema');
        $notification->setTitulo($titulo);
        $notification->setMensaje('Mensaje privado de prueba.');

        $em->persist($notification);
        $em->flush();

        return $notification;
    }
}
