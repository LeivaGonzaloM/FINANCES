<?php

namespace App\Tests\Functional;

use App\Entity\Account;
use App\Entity\Category;
use App\Entity\Notification;
use App\Entity\SpendingLimit;
use App\Entity\Transaction;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class PrivacyAndBudgetsTest extends DatabaseWebTestCase
{
    public function testPrivacyModeMasksEveryAmountAndPersistsThePreference(): void
    {
        $user = $this->createUser('privacidad@example.com');
        $account = $this->createAccount($user, 'Cuentavisible');
        $this->createTransaction($user, $account, '1234.56', 'Compra visible');

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $aviso = new Notification();
        $aviso->setUser($user);
        $aviso->setTipo('sistema');
        $aviso->setTitulo('Aviso con monto');
        $aviso->setMensaje('Tu límite se superó: gastaste $ 1234,56 de un máximo de $ 2000,00.');
        $em->persist($aviso);
        $em->flush();

        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/home');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('1.234,56', $crawler->html());
        self::assertSame(1, $crawler->filter('[data-privacy-toggle] .bi-eye')->count());
        self::assertSame(0, $crawler->filter('[data-privacy-toggle] .bi-eye-slash')->count());

        if (1 !== preg_match('/data-privacy-token="([^"]+)"/', $crawler->html(), $matches)) {
            self::fail('No se encontró el token CSRF del modo privacidad.');
        }

        $this->client->request(
            'POST',
            '/api/user/privacidad',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $matches[1]],
            json_encode(['ocultar' => true], \JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        $crawler = $this->client->request('GET', '/home');
        $html = $crawler->html();
        self::assertStringContainsString('****', $html);
        self::assertStringNotContainsString('1.234,56', $html);
        self::assertStringNotContainsString('$ 1,2k', $html);
        self::assertSame(1, $crawler->filter('[data-privacy-toggle] .bi-eye-slash')->count());
        self::assertSame('true', $crawler->filter('[data-privacy-toggle]')->attr('aria-pressed'));

        // Cambiar la apariencia no debe desactivar el modo privacidad: el
        // endpoint de tema conserva las claves que no son de apariencia.
        if (1 !== preg_match('/id="themeCsrfToken" value="([^"]+)"/', $crawler->html(), $themeMatches)) {
            self::fail('No se encontró el token CSRF del tema en el layout.');
        }
        $this->client->request(
            'POST',
            '/api/user/theme',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $themeMatches[1]],
            json_encode(['mode' => 'light'], \JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();
        $crawler = $this->client->request('GET', '/home');
        self::assertStringContainsString('****', $crawler->html());

        $avisos = $this->client->request('GET', '/notificaciones');
        self::assertStringNotContainsString('1234,56', $avisos->html());
        self::assertStringContainsString('****', $avisos->html());

        $this->client->request('GET', '/api/offline/snapshot');
        self::assertResponseIsSuccessful();
        $snapshot = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertTrue($snapshot['user']['ocultarMontos']);

        $this->client->request(
            'POST',
            '/api/user/privacidad',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $matches[1]],
            json_encode(['ocultar' => false], \JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        $crawler = $this->client->request('GET', '/home');
        self::assertStringContainsString('1.234,56', $crawler->html());
        self::assertSame(1, $crawler->filter('[data-privacy-toggle] .bi-eye')->count());
    }

    public function testPrivacyEndpointRejectsInvalidCsrfToken(): void
    {
        $user = $this->createUser('privacidad-csrf@example.com');
        $this->client->loginUser($user);

        $this->client->request(
            'POST',
            '/api/user/privacidad',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => 'token-invalido'],
            json_encode(['ocultar' => true], \JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(403);
    }

    public function testCategoryBudgetsShowGreenYellowAndRedProgress(): void
    {
        $user = $this->createUser('presupuestos@example.com');
        $account = $this->createAccount($user, 'Cuenta presupuestos');

        $comida = $this->createCategory($user, 'Comida');
        $entretenimiento = $this->createCategory($user, 'Entretenimiento');
        $transporte = $this->createCategory($user, 'Transporte');

        $this->createTransaction($user, $account, '20.00', 'Comida', $comida);
        $this->createTransaction($user, $account, '80.00', 'Cine', $entretenimiento);
        $this->createTransaction($user, $account, '110.00', 'Taxi', $transporte);

        $this->createLimit($user, 'Comida', $comida, '100.00');
        $this->createLimit($user, 'Entretenimiento', $entretenimiento, '100.00');
        $this->createLimit($user, 'Transporte', $transporte, '100.00');

        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/limites');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Presupuestos por categoría', $crawler->html());
        self::assertSame(1, $crawler->filter('[data-limit-progress][data-budget-level="success"]')->count());
        self::assertSame(1, $crawler->filter('[data-limit-progress][data-budget-level="warning"]')->count());
        self::assertSame(1, $crawler->filter('[data-limit-progress][data-budget-level="danger"]')->count());

        $home = $this->client->request('GET', '/home');
        self::assertSame(1, $home->filter('[data-limit-progress][data-budget-level="success"]')->count());
        self::assertSame(1, $home->filter('[data-limit-progress][data-budget-level="warning"]')->count());
        self::assertSame(1, $home->filter('[data-limit-progress][data-budget-level="danger"]')->count());
    }

    private function createUser(string $email): User
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail($email);
        $user->setUsername($email);
        $user->setRoles(['ROLE_USER']);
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

    private function createTransaction(User $user, Account $account, string $monto, string $descripcion, ?Category $category = null): Transaction
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $transaction = new Transaction();
        $transaction->setUser($user);
        $transaction->setAccount($account);
        $transaction->setCategory($category);
        $transaction->setTipo('gasto');
        $transaction->setMonto($monto);
        $transaction->setDescripcion($descripcion);
        $transaction->setFecha(new \DateTime('today 12:00'));
        $transaction->setSincronizado(true);

        $em->persist($transaction);
        $em->flush();

        return $transaction;
    }

    private function createLimit(User $user, string $nombre, Category $category, string $monto): SpendingLimit
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $limit = new SpendingLimit();
        $limit->setUser($user);
        $limit->setNombre($nombre);
        $limit->setCategory($category);
        $limit->setPeriodo(SpendingLimit::PERIOD_MONTH);
        $limit->setMontoLimite($monto);

        $em->persist($limit);
        $em->flush();

        return $limit;
    }
}
