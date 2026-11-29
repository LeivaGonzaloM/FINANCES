<?php

namespace App\Tests\Functional;

use App\Entity\Account;
use App\Entity\Currency;
use App\Entity\User;
use App\Entity\WalletType;
use App\Service\CatalogSeeder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class CatalogManagementTest extends DatabaseWebTestCase
{
    public function testSeederCanRunRepeatedlyWithoutDuplicatingRows(): void
    {
        $seeder = static::getContainer()->get(CatalogSeeder::class);
        $seeder->seed();
        $seeder->seed();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        self::assertSame(3, $em->getRepository(Currency::class)->count([]));
        self::assertSame(4, $em->getRepository(WalletType::class)->count([]));
        self::assertCount(16, $em->getRepository(\App\Entity\Category::class)->findBy(['user' => null]));
    }

    public function testCatalogIndexesAreRestrictedToAdmins(): void
    {
        $this->client->loginUser($this->createUser('catalog-user@example.com'));
        foreach (['/admin/currency', '/admin/wallet-type'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseStatusCodeSame(403, $url);
        }

        $this->client->loginUser($this->createUser('catalog-admin@example.com', ['ROLE_USER', 'ROLE_ADMIN']));
        foreach (['/admin/currency', '/admin/wallet-type'] as $url) {
            $crawler = $this->client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
            self::assertGreaterThan(0, $crawler->filter('table')->count(), $url);
        }
    }

    public function testAccountFormUsesTheAdminManagedCatalogs(): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $clp = new Currency();
        $clp->setCodigo('clp')->setNombre('Peso chileno')->setSimbolo('CLP$')->setDecimales(0);
        $em->persist($clp);

        $cheque = new WalletType();
        $cheque->setCodigo('cheque')->setNombre('Cheque')->setDescripcion('Cheques en cartera');
        $em->persist($cheque);
        $em->flush();

        $this->client->loginUser($this->createUser('catalog-form@example.com'));
        $crawler = $this->client->request('GET', '/cuentas/nueva');
        self::assertResponseIsSuccessful();

        $html = $crawler->html();
        self::assertStringContainsString('value="CLP"', $html);
        self::assertStringContainsString('Peso chileno · CLP', $html);
        self::assertStringContainsString('value="cheque"', $html);
        self::assertStringContainsString('Cheque · cheque', $html);
    }

    public function testUnknownCurrencyAndWalletTypeCodesAreRejected(): void
    {
        $user = $this->createUser('catalog-validation@example.com');
        $account = new Account();
        $account->setUser($user)
            ->setNombre('Cuenta inválida')
            ->setMoneda('XXX')
            ->setTipo('juguete')
            ->setSaldoInicial('0.00');

        $violations = static::getContainer()->get(ValidatorInterface::class)->validate($account);
        $paths = [];
        foreach ($violations as $violation) {
            $paths[] = $violation->getPropertyPath();
        }

        self::assertContains('moneda', $paths);
        self::assertContains('tipo', $paths);
    }

    private function createUser(string $email, array $roles = ['ROLE_USER']): User
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail($email)
            ->setUsername($email)
            ->setRoles($roles)
            ->setIsActive(true)
            ->setCreatedAt(new \DateTimeImmutable());
        $user->setPassword($hasher->hashPassword($user, 'ClaveSegura123!'));
        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }
}
