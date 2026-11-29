<?php

namespace App\Tests\Functional;

use App\Entity\Account;
use App\Entity\Category;
use App\Entity\Persona;
use App\Entity\Transaction;
use App\Entity\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class DomainValidationTest extends DatabaseWebTestCase
{
    public function testTransactionGetsOfflineUuidAndDefaults(): void
    {
        $transaction = new Transaction();

        self::assertNotNull($transaction->getFecha());
        self::assertFalse($transaction->isSincronizado());
        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $transaction->getUuidOffline(),
        );
    }

    public function testTransactionRejectsAnotherUsersAccount(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $owner = $this->createUser('owner@example.com');
        $other = $this->createUser('other@example.com');

        $account = new Account();
        $account->setNombre('Cuenta del owner');
        $account->setTipo('banco');
        $account->setUser($owner);

        $transaction = new Transaction();
        $transaction->setMonto('10.00');
        $transaction->setTipo('gasto');
        $transaction->setUser($other);
        $transaction->setAccount($account);

        $violations = static::getContainer()->get(ValidatorInterface::class)->validate($transaction);

        self::assertGreaterThan(0, \count($violations));
        self::assertSame('account', $violations->get(0)->getPropertyPath());
    }

    public function testCorporateProfileRequiresRazonSocial(): void
    {
        $persona = new Persona();
        $persona->setNombre('Ana');
        $persona->setApellido('Pérez');
        $persona->setDni('12345678');
        $persona->setDireccion('Calle Falsa 123');
        $persona->setTipoPerfil('empresarial');
        $persona->setUser($this->createUser('empresa@example.com'));

        $violations = static::getContainer()->get(ValidatorInterface::class)->validate($persona);

        self::assertGreaterThan(0, \count($violations));
        self::assertSame('razonSocial', $violations->get(0)->getPropertyPath());
    }

    public function testUsernameIsUniqueInDatabase(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $this->createUser('unico@example.com');

        $duplicate = new User();
        $duplicate->setEmail('otro@example.com');
        $duplicate->setUsername('unico@example.com');
        $duplicate->setRoles(['ROLE_USER']);
        $duplicate->setIsActive(true);
        $duplicate->setPassword('hash');

        $entityManager->persist($duplicate);

        $this->expectException(UniqueConstraintViolationException::class);
        $entityManager->flush();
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
        $user->setPassword($hasher->hashPassword($user, 'ClaveSegura123!'));

        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }
}
