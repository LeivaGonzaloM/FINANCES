<?php

namespace App\Tests\Functional;

use App\Entity\Account;
use App\Entity\Category;
use App\Entity\SavingsGoal;
use App\Entity\Shortcut;
use App\Entity\SpendingLimit;
use App\Entity\Transaction;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class FinanceModulesTest extends DatabaseWebTestCase
{
    public function testHomeShowsRealDataInsteadOfExampleValues(): void
    {
        $user = $this->createUser('home-real@example.com');
        $account = $this->createAccount($user, 'Cuenta principal');
        $category = $this->createCategory($user, 'Supermercado');
        $this->createTransaction($user, $account, $category, 'gasto', '1500.00', 'Compra semanal');
        $this->createShortcut($user, $account, $category, 'Compra semanal');

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/home');

        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('Datos de ejemplo', $crawler->html());
        self::assertStringContainsString('Cuenta principal', $crawler->html());
        self::assertStringContainsString('Compra semanal', $crawler->html());
        self::assertStringContainsString('1.500,00', $crawler->html());
        self::assertStringNotContainsString('Revisá los avisos de límites', $crawler->html());
        self::assertStringNotContainsString('Tu progreso hacia cada meta', $crawler->html());
    }

    public function testHomeRespectsPeriodFilterForIncomeExpensesAndBalance(): void
    {
        $user = $this->createUser('home-periodos@example.com');
        $account = $this->createAccount($user, 'Cuenta del período');
        $hoy = new \DateTime('today 10:00:00');
        $mesPasado = new \DateTime('first day of last month 10:00:00');

        $this->createTransaction($user, $account, null, 'ingreso', '300.00', 'Ingreso de hoy', $hoy);
        $this->createTransaction($user, $account, null, 'gasto', '100.00', 'Gasto de hoy', $hoy);
        $this->createTransaction($user, $account, null, 'ingreso', '2000.00', 'Ingreso anterior', $mesPasado);
        $this->createTransaction($user, $account, null, 'gasto', '900.00', 'Gasto anterior', $mesPasado);

        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/home?periodo=dia');
        self::assertResponseIsSuccessful();
        self::assertSame('+ $ 300,00', trim($crawler->filter('[data-home-stat="ingresos"]')->text()));
        self::assertSame('- $ 100,00', trim($crawler->filter('[data-home-stat="gastos"]')->text()));
        self::assertSame('$ 200,00', trim($crawler->filter('[data-home-stat="balance"]')->text()));
        self::assertStringContainsString('Acumulado histórico: $ 1.300,00', $crawler->html());

        $crawler = $this->client->request('GET', '/home?periodo=todo');
        self::assertResponseIsSuccessful();
        self::assertSame('+ $ 2.300,00', trim($crawler->filter('[data-home-stat="ingresos"]')->text()));
        self::assertSame('- $ 1.000,00', trim($crawler->filter('[data-home-stat="gastos"]')->text()));
        self::assertSame('$ 1.300,00', trim($crawler->filter('[data-home-stat="balance"]')->text()));
    }

    public function testHomeChartsUseOnlyAuthenticatedUserData(): void
    {
        $user = $this->createUser('chart-owner@example.com');
        $otro = $this->createUser('chart-other@example.com');
        $cuenta = $this->createAccount($user, 'Cuenta del gráfico');
        $cuentaAjena = $this->createAccount($otro, 'Cuenta ajena');
        $categoria = $this->createCategory($user, 'Supermercado');

        $this->createTransaction($user, $cuenta, null, 'ingreso', '1200.00', 'Ingreso del gráfico');
        $this->createTransaction($user, $cuenta, $categoria, 'gasto', '400.00', 'Compra del gráfico');
        $this->createTransaction($otro, $cuentaAjena, null, 'ingreso', '9999.00', 'Ingreso ajeno');

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/home');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('[data-finance-charts]')->count());
        self::assertSame(5, $crawler->filter('[data-chart-grid] line')->count());
        self::assertSame(12, $crawler->filter('[data-chart-x-labels] text')->count());
        self::assertStringContainsString('1.200,00', $crawler->filter('[data-chart-kpi="income"]')->text());
        self::assertStringContainsString('400,00', $crawler->filter('[data-chart-kpi="expense"]')->text());
        self::assertStringContainsString('Supermercado', $crawler->filter('[data-donut-segments] title')->text());
        self::assertStringNotContainsString('9.999,00', $crawler->html());
    }

    public function testHomeShowsPlanningLimitsAndGoals(): void
    {
        $user = $this->createUser('home-planificacion@example.com');
        $this->createLimit($user, 'Tope de prueba');
        $this->createGoal($user, 'Fondo de emergencia', '1000.00', '250.00');

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/home');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('[data-home-planning]')->count());
        self::assertStringContainsString('Tope de prueba', $crawler->html());
        self::assertStringContainsString('Fondo de emergencia', $crawler->html());
        self::assertStringContainsString('25%', $crawler->html());
        self::assertSame(1, $crawler->filter('[data-home-planning] a[href="/limites"]')->count());
        self::assertSame(1, $crawler->filter('[data-home-planning] a[href="/ahorros"]')->count());
    }

    public function testMovementsCanBeFilteredAndEdited(): void
    {
        $user = $this->createUser('movimientos@example.com');
        $accountA = $this->createAccount($user, 'Efectivo');
        $accountB = $this->createAccount($user, 'Banco');
        $category = $this->createCategory($user, 'Comida');
        $coffee = $this->createTransaction($user, $accountA, $category, 'gasto', '100.00', 'Cafe diario');
        $this->createTransaction($user, $accountB, $category, 'ingreso', '200.00', 'IngresoFiltradoUnico');

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/movimientos?q=Cafe&tipo=gasto');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Cafe diario', $crawler->html());
        self::assertStringNotContainsString('IngresoFiltradoUnico', $crawler->html());

        $crawler = $this->client->request('GET', '/movimientos/'.$coffee->getId().'/editar');
        self::assertResponseIsSuccessful();
        $form = $crawler->selectButton('Guardar cambios')->form();
        $form['transaction[monto]'] = '125.50';
        $this->client->submit($form);

        self::assertResponseRedirects('/movimientos');
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $saved = $entityManager->getRepository(Transaction::class)->find($coffee->getId());
        self::assertNotNull($saved);
        self::assertSame('125.50', $saved->getMonto());
    }

    public function testAccountsCanBeCreatedEditedAndDeletedFromFrontend(): void
    {
        $user = $this->createUser('cuentas-crud@example.com');
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/cuentas/nueva');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Guardar cuenta')->form();
        $form['account[nombre]'] = 'Cuenta de prueba';
        $form['account[tipo]'] = 'banco';
        $form['account[moneda]'] = 'ARS';
        $form['account[saldoInicial]'] = '1500.00';
        $this->client->submit($form);

        self::assertResponseRedirects('/cuentas');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $account = $entityManager->getRepository(Account::class)->findOneBy(['nombre' => 'Cuenta de prueba']);
        self::assertNotNull($account);

        $crawler = $this->client->request('GET', '/cuentas/'.$account->getId().'/editar');
        self::assertResponseIsSuccessful();
        $form = $crawler->selectButton('Guardar cuenta')->form();
        $form['account[nombre]'] = 'Cuenta editada';
        $this->client->submit($form);

        self::assertResponseRedirects('/cuentas');
        $entityManager->clear();
        $saved = $entityManager->find(Account::class, $account->getId());
        self::assertNotNull($saved);
        self::assertSame('Cuenta editada', $saved->getNombre());

        $crawler = $this->client->request('GET', '/cuentas');
        self::assertStringContainsString('Cuenta editada', $crawler->html());
        $deleteForm = $crawler->filter('form[action$="/eliminar"]')->form();
        $this->client->submit($deleteForm);

        self::assertResponseRedirects('/cuentas');
        $entityManager->clear();
        self::assertNull($entityManager->find(Account::class, $saved->getId()));
    }

    public function testInvalidQuickTransactionReturnsToListingWithFlash(): void
    {
        $user = $this->createUser('movimiento-invalido@example.com');
        $this->createAccount($user, 'Cuenta válida');
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/movimientos');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Guardar Transacción')->form();
        $form['transaction[monto]'] = '';
        $this->client->submit($form);

        self::assertResponseRedirects('/movimientos');
        $crawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('No se pudo guardar', $crawler->html());
        self::assertStringContainsString('Movimientos', $crawler->html());
    }

    public function testShortcutsAreCreatedListedAndDeleted(): void
    {
        $user = $this->createUser('atajos@example.com');
        $account = $this->createAccount($user, 'Billetera');
        $category = $this->createCategory($user, 'Transporte');

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/atajos/nuevo');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Guardar suscripción')->form();
        $form['shortcut[nombre]'] = 'Taxi diario';
        $form['shortcut[icono]'] = 'bi bi-car-front';
        $form['shortcut[tipo]'] = 'gasto';
        $form['shortcut[monto]'] = '250.00';
        $form['shortcut[account]'] = (string) $account->getId();
        $form['shortcut[category]'] = (string) $category->getId();
        $form['shortcut[descripcion]'] = 'Viaje al trabajo';
        $form['shortcut[dia]'] = '5';
        $form['shortcut[avisoDias]'] = '2';
        $form['shortcut[autoRegistrar]'] = '1';
        $form['shortcut[activo]'] = '1';
        $this->client->submit($form);

        self::assertResponseRedirects('/atajos');

        $crawler = $this->client->request('GET', '/atajos');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Taxi diario', $crawler->html());
        self::assertSelectorExists('[data-shortcut-launch]');
        self::assertStringContainsString('data-monto="250', $crawler->html());
        self::assertStringContainsString('Día 5', $crawler->html());
        self::assertStringContainsString('Automático', $crawler->html());
        self::assertStringContainsString('2d antes', $crawler->html());

        $deleteForm = $crawler->filter('form[action$="/eliminar"]')->form();
        $this->client->submit($deleteForm);
        self::assertResponseRedirects('/atajos');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        self::assertSame(0, $entityManager->getRepository(Shortcut::class)->count([]));
    }

    public function testReportsExportToXlsxCsvAndPdf(): void
    {
        $user = $this->createUser('reportes@example.com');
        $account = $this->createAccount($user, 'Cuenta reporte');
        $this->createTransaction($user, $account, null, 'ingreso', '750.00', 'Factura');

        $this->client->loginUser($user);

        foreach (['xlsx', 'csv', 'pdf'] as $format) {
            $crawler = $this->client->request('GET', '/reportes');
            self::assertResponseIsSuccessful();

            $form = $crawler->selectButton('Generar y descargar')->form();
            $form['report[table]'] = 'transacciones';
            $form['report[format]'] = $format;
            $form['report[from]'] = '2026-01-01';
            $form['report[to]'] = '2026-12-31';
            $this->client->submit($form);

            self::assertResponseIsSuccessful();
            $content = $this->client->getResponse()->getContent();
            self::assertNotEmpty($content);

            $contentType = $this->client->getResponse()->headers->get('Content-Type');
            match ($format) {
                'xlsx' => self::assertStringContainsString('spreadsheetml.sheet', (string) $contentType),
                'csv' => self::assertStringContainsString('text/csv', (string) $contentType),
                'pdf' => self::assertStringStartsWith('%PDF', $content),
            };
        }
    }

    public function testAnotherUsersMovementsAreNotAccessible(): void
    {
        $owner = $this->createUser('dueno@example.com');
        $other = $this->createUser('otro@example.com');
        $account = $this->createAccount($owner, 'Cuenta privada');
        $transaction = $this->createTransaction($owner, $account, null, 'gasto', '10.00', 'Privado');

        $this->client->loginUser($other);
        $this->client->request('GET', '/movimientos/'.$transaction->getId().'/editar');
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/cuentas/'.$account->getId().'/editar');
        self::assertResponseStatusCodeSame(404);
    }

    public function testMalformedDateFilterIsRejected(): void
    {
        $this->client->loginUser($this->createUser('fechas-malformateadas@example.com'));

        $this->client->request('GET', '/movimientos?desde=15/06/2026');
        self::assertResponseStatusCodeSame(400);
    }

    public function testSearchDoesNotLeakMovementsFromAnotherUsersAccountOrCategory(): void
    {
        $owner = $this->createUser('busqueda-dueno@example.com');
        $other = $this->createUser('busqueda-otro@example.com');

        $ownerAccount = $this->createAccount($owner, 'Compartida');
        $ownerCategory = $this->createCategory($owner, 'Compartida');
        $this->createTransaction($owner, $ownerAccount, $ownerCategory, 'gasto', '10.00', 'Movimiento propio');

        $otherAccount = $this->createAccount($other, 'Compartida');
        $otherCategory = $this->createCategory($other, 'Compartida');
        $this->createTransaction($other, $otherAccount, $otherCategory, 'gasto', '20.00', 'Movimiento ajeno');

        $this->client->loginUser($owner);
        $crawler = $this->client->request('GET', '/movimientos?q=Compartida');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Movimiento propio', $crawler->html());
        self::assertStringNotContainsString('Movimiento ajeno', $crawler->html());
    }

    public function testSidebarLinksAndButtonsResolveToRealDestinations(): void
    {
        $admin = $this->createUser('sidebar-admin@example.com', ['ROLE_USER', 'ROLE_ADMIN']);
        $this->client->loginUser($admin);

        $crawler = $this->client->request('GET', '/home');
        self::assertResponseIsSuccessful();

        $urls = [];
        foreach ($crawler->filter('.sidebar-left nav a.nav-item-glass') as $link) {
            $href = $link->getAttribute('href');
            self::assertNotEmpty($href, 'Todo enlace del sidebar debe tener destino.');
            $urls[$href] = true;
        }

        self::assertNotEmpty($urls);
        foreach (array_keys($urls) as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful(sprintf('El enlace del sidebar "%s" no responde correctamente.', $url));
        }

        self::assertSame(0, $crawler->filter('.sidebar-left button[data-bs-target="#themeModal"]')->count());
        self::assertSame(0, $crawler->filter('.sidebar-left a[href="/notificaciones"]')->count());
        self::assertSame(1, $crawler->filter('#themeModal')->count());
        self::assertSame(0, $crawler->filter('#profileDataModal')->count());
        self::assertSame(1, $crawler->filter('#userSidecarMenu a[href="/perfil"]')->count());
        self::assertSame(1, $crawler->filter('#userSidecarMenu a[href="/notificaciones"]')->count());
        self::assertSame(1, $crawler->filter('button.profile-avatar-button[aria-controls="userSidecarMenu"]')->count());
        self::assertSame(1, $crawler->filter('.sidebar-left nav[data-controller="sidebar"][data-action*="keydown->sidebar#onKeydown"][data-action*="click->sidebar#onClick"]')->count());
        self::assertGreaterThan(0, $crawler->filter('.sidebar-left a[data-sidebar-item]')->count());
        self::assertSame(0, $crawler->filter('.sidebar-left a[data-bs-dismiss="offcanvas"], #mobileSidebar a[data-bs-dismiss="offcanvas"]')->count(), 'Los enlaces del menú no deben cancelar la navegación al cerrar el offcanvas.');
        self::assertSame(1, $crawler->filter('.sidebar-left .sidebar-role-badge')->count());
        self::assertSame(1, $crawler->filter('#mobileSidebar .sidebar-role-badge')->count());
        self::assertStringContainsString('Administrador', $crawler->filter('.sidebar-left .sidebar-role-badge')->text());
        self::assertSame(1, $crawler->filter('a[aria-label="Centro de notificaciones"] i.bi-bell-fill')->count());
    }

    public function testSidebarLinksWorkFromNotificationsPage(): void
    {
        $user = $this->createUser('rutas-notificaciones@example.com');
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/notificaciones');
        self::assertResponseIsSuccessful();

        $urls = [];
        foreach ($crawler->filter('.sidebar-left nav a.nav-item-glass') as $link) {
            $href = $link->getAttribute('href');
            self::assertNotEmpty($href, 'Todo enlace del sidebar debe tener destino.');
            $urls[$href] = true;
        }

        self::assertStringContainsString('Volver al resumen', $crawler->html());
        self::assertContains('/home', array_keys($urls), 'Debe poder volver al resumen desde notificaciones.');
        self::assertSame(0, $crawler->filter('.sidebar-role-badge')->count(), 'Un usuario estándar no debe mostrar la etiqueta de administrador.');
        foreach (array_keys($urls) as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful(sprintf('Desde notificaciones, el enlace "%s" no responde.', $url));
        }
    }

    private function createUser(string $email, array $roles = ['ROLE_USER']): User
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail($email);
        $user->setUsername($email);
        $user->setRoles($roles);
        $user->setIsActive(true);
        $user->setCreatedAt(new \DateTimeImmutable());
        $user->setPassword($hasher->hashPassword($user, 'ClaveSegura123!'));

        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }

    private function createAccount(User $user, string $nombre): Account
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $account = new Account();
        $account->setNombre($nombre);
        $account->setTipo('efectivo');
        $account->setMoneda('ARS');
        $account->setSaldoInicial('0.00');
        $account->setUser($user);

        $entityManager->persist($account);
        $entityManager->flush();

        return $account;
    }

    private function createCategory(User $user, string $nombre): Category
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $category = new Category();
        $category->setNombre($nombre);
        $category->setTipo('gasto');
        $category->setColorHex('#d4af37');
        $category->setIcono('bi bi-tag');
        $category->setUser($user);

        $entityManager->persist($category);
        $entityManager->flush();

        return $category;
    }

    private function createTransaction(
        User $user,
        Account $account,
        ?Category $category,
        string $tipo,
        string $monto,
        string $descripcion,
        ?\DateTime $fecha = null,
    ): Transaction {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $transaction = new Transaction();
        $transaction->setUser($user);
        $transaction->setAccount($account);
        $transaction->setCategory($category);
        $transaction->setTipo($tipo);
        $transaction->setMonto($monto);
        $transaction->setDescripcion($descripcion);
        $transaction->setFecha($fecha ?? new \DateTime('today 10:00:00'));
        $transaction->setSincronizado(true);

        $entityManager->persist($transaction);
        $entityManager->flush();

        return $transaction;
    }

    private function createLimit(User $user, string $nombre): SpendingLimit
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $limit = new SpendingLimit();
        $limit->setUser($user);
        $limit->setNombre($nombre);
        $limit->setPeriodo(SpendingLimit::PERIOD_MONTH);
        $limit->setMontoLimite('100.00');

        $entityManager->persist($limit);
        $entityManager->flush();

        return $limit;
    }

    private function createGoal(User $user, string $nombre, string $objetivo, string $actual): SavingsGoal
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $goal = new SavingsGoal();
        $goal->setUser($user);
        $goal->setNombre($nombre);
        $goal->setMontoObjetivo($objetivo);
        $goal->setMontoActual($actual);

        $entityManager->persist($goal);
        $entityManager->flush();

        return $goal;
    }

    private function createShortcut(
        User $user,
        Account $account,
        Category $category,
        string $nombre,
    ): Shortcut {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $shortcut = new Shortcut();
        $shortcut->setUser($user);
        $shortcut->setAccount($account);
        $shortcut->setCategory($category);
        $shortcut->setNombre($nombre);
        $shortcut->setIcono('bi bi-cart3');
        $shortcut->setTipo('gasto');
        $shortcut->setMonto('1500.00');
        $shortcut->setDescripcion('Atajo de prueba');

        $entityManager->persist($shortcut);
        $entityManager->flush();

        return $shortcut;
    }
}
