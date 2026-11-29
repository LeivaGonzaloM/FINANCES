<?php

namespace App\Tests\Functional;

use App\Entity\Account;
use App\Entity\Transaction;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class OfflinePwaTest extends DatabaseWebTestCase
{
    public function testSnapshotRequiresAuthentication(): void
    {
        $this->client->request('GET', '/api/offline/snapshot');

        self::assertResponseRedirects('/login');
    }

    public function testSnapshotContainsOnlyTheAuthenticatedUsersData(): void
    {
        $user = $this->createUser('offline-owner@example.com');
        $other = $this->createUser('offline-other@example.com');

        $account = $this->createAccount($user, 'Cuenta offline');
        $this->createTransaction($user, $account, '50.00', 'Ingreso offline');
        $this->createAccount($other, 'Cuenta ajena');

        $this->client->loginUser($user);
        $this->client->request('GET', '/api/offline/snapshot');

        self::assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);

        self::assertArrayHasKey('generatedAt', $data);
        self::assertArrayHasKey('today', $data);
        self::assertSame('offline-owner@example.com', $data['user']['email']);
        self::assertSame('Cuenta offline', $data['accounts'][0]['nombre']);
        self::assertSame('Ingreso offline', $data['transactions'][0]['descripcion']);
        self::assertEquals(50.0, $data['transactions'][0]['monto']);
        self::assertStringContainsString(
            'no-store',
            (string) $this->client->getResponse()->headers->get('Cache-Control'),
        );
        self::assertStringNotContainsString('Cuenta ajena', (string) $this->client->getResponse()->getContent());
    }

    public function testOfflineReplayHeaderPersistsTransactionWithoutBrowserCsrf(): void
    {
        $user = $this->createUser('offline-replay@example.com');
        $account = $this->createAccount($user, 'Cuenta replay');
        $this->client->loginUser($user);

        $this->client->request('POST', '/movimientos/nuevo', [
            'transaction' => [
                'tipo' => 'ingreso',
                'monto' => '432.10',
                'fecha' => '2026-11-19T10:00',
                'account' => (string) $account->getId(),
                'descripcion' => 'Replay offline',
            ],
        ], [], ['HTTP_X_FINANCE_REPLAY' => '1']);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('X-Finance-Saved', '1');
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertTrue($data['saved']);

        $this->client->request('GET', '/api/offline/snapshot');
        $snapshot = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('Replay offline', $snapshot['transactions'][0]['descripcion']);
        self::assertEquals(432.10, $snapshot['transactions'][0]['monto']);
    }

    public function testServiceWorkerIsServedWithDynamicVersion(): void
    {
        $this->client->request('GET', '/sw.js');

        // Si el archivo vuelve a public/, el servidor web lo sirve antes que
        // Symfony y la versión dinámica deja de aplicarse.
        self::assertFileDoesNotExist(\dirname(__DIR__, 2).'/public/sw.js');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/javascript; charset=UTF-8');
        self::assertStringContainsString(
            'no-cache',
            (string) $this->client->getResponse()->headers->get('Cache-Control'),
        );
        self::assertResponseHeaderSame('Service-Worker-Allowed', '/');

        $script = (string) $this->client->getResponse()->getContent();
        self::assertMatchesRegularExpression("/const CACHE_NAME = 'finances-pwa-[a-f0-9]{12}';/", $script);
        self::assertStringContainsString("const SYNC_TAG = 'finances-sync';", $script);
        self::assertStringContainsString("const PRIVATE_PAGES_CACHE = 'finances-private-pages-v1';", $script);
    }

    public function testOfflineClientAndServiceWorkerDeclareSync(): void
    {
        $offlineJs = (string) file_get_contents(\dirname(__DIR__, 2).'/assets/offline.js');
        $swJs = (string) file_get_contents(\dirname(__DIR__, 2).'/resources/sw/sw.js');

        self::assertStringContainsString("'/api/offline/snapshot'", $offlineJs);
        self::assertStringContainsString('FINANCES_OFFLINE_STATUS', $offlineJs);
        self::assertStringContainsString('dataset.financesApp', $offlineJs);
        self::assertStringContainsString("'X-Finance-Offline': '1'", $offlineJs);
        self::assertStringContainsString("headers.set('X-Finance-Replay', '1')", $offlineJs);
        self::assertStringContainsString("field.name.endsWith('[_token]')", $offlineJs);
        self::assertStringContainsString(
            'new URL(source.pathname + source.search, window.location.href)',
            $offlineJs,
        );
        self::assertStringContainsString('syncInProgress', $offlineJs);
        self::assertStringContainsString('No se pudo sincronizar', $offlineJs);
        self::assertStringContainsString("if (navigator.onLine) {\n        requestSync();\n    }", $offlineJs);
        self::assertStringContainsString('self.addEventListener(\'sync\'', $swJs);
        self::assertStringContainsString('queueRequest(request', $swJs);
        self::assertStringContainsString('registerBackgroundSync()', $swJs);
        self::assertStringContainsString("request.headers.get('X-Finance-Offline')", $swJs);
        self::assertStringContainsString("self.addEventListener('sync'", $swJs);
    }

    public function testHomeOffersDistinctActionsAndOfflineShell(): void
    {
        $user = $this->createUser('offline-home@example.com');
        $account = $this->createAccount($user, 'Cuenta offline home');
        $this->createTransaction($user, $account, '25.00', 'Movimiento offline');

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/home');

        self::assertResponseIsSuccessful();
        $html = $crawler->html();

        self::assertStringContainsString('data-finances-app="true"', $html);
        self::assertStringContainsString('id="offlineBanner"', $html);
        self::assertStringContainsString('data-home-stat="balance"', $html);
        self::assertStringNotContainsString('>Administrar<', $html);
        self::assertStringContainsString('Ver presupuestos', $html);
        self::assertStringContainsString('Ver objetivos', $html);
        self::assertStringContainsString('Ver cuentas', $html);
        self::assertSame(1, $crawler->filter('[data-transaction-list]')->count());
    }

    private function createUser(string $email): User
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail($email);
        $user->setUsername($email);
        $user->setRoles(['ROLE_USER']);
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

    private function createTransaction(User $user, Account $account, string $monto, string $descripcion): Transaction
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $transaction = new Transaction();
        $transaction->setUser($user);
        $transaction->setAccount($account);
        $transaction->setTipo('ingreso');
        $transaction->setMonto($monto);
        $transaction->setDescripcion($descripcion);
        $transaction->setFecha(new \DateTime('today 10:00:00'));
        $transaction->setSincronizado(true);

        $entityManager->persist($transaction);
        $entityManager->flush();

        return $transaction;
    }
}
