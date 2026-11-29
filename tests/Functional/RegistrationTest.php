<?php

namespace App\Tests\Functional;

use App\Entity\Persona;
use App\Entity\User;
use App\Tests\Support\UploadedImageTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class RegistrationTest extends DatabaseWebTestCase
{
    use UploadedImageTrait;

    public function testRegistrationFlowCreatesUserAndPersonaAndLogsIn(): void
    {
        $crawler = $this->client->request('GET', '/register/step1');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Siguiente Paso')->form();
        $form['registration_step1[username]'] = 'tester';
        $form['registration_step1[email]'] = 'tester@example.com';
        $form['registration_step1[plainPassword]'] = 'ClaveSegura123!';
        $this->client->submit($form);
        self::assertResponseRedirects('/register/step1');

        $crawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('DNI', $crawler->text());

        $form = $crawler->selectButton('Finalizar Registro')->form();
        $form['registration_step2[nombre]'] = 'Ana';
        $form['registration_step2[apellido]'] = 'Pérez';
        $form['registration_step2[dni]'] = '12345678';
        $form['registration_step2[direccion]'] = 'Calle Falsa 123';
        $form['registration_step2[tipoPerfil]'] = 'personal';
        $this->client->submit($form);
        self::assertResponseRedirects();

        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'tester@example.com']);
        $persona = $entityManager->getRepository(Persona::class)->findOneBy(['dni' => '12345678']);

        self::assertNotNull($user);
        self::assertNotNull($persona);
        self::assertSame('tester', $user->getUsername());
        self::assertSame('Ana', $persona->getNombre());
        self::assertTrue($user->isActive());
    }

    public function testRegistrationCanUploadProfilePhotoFromDevice(): void
    {
        $png = $this->createTemporaryPng('registration');

        $crawler = $this->client->request('GET', '/register/step1');
        $form = $crawler->selectButton('Siguiente Paso')->form();
        $form['registration_step1[username]'] = 'fototest';
        $form['registration_step1[email]'] = 'fototest@example.com';
        $form['registration_step1[plainPassword]'] = 'ClaveSegura123!';
        $this->client->submit($form);
        $crawler = $this->client->followRedirect();

        self::assertSame(1, $crawler->filter('input[type="file"][name="registration_step2[fotoPerfilArchivo]"]')->count());

        $form = $crawler->selectButton('Finalizar Registro')->form();
        $form['registration_step2[nombre]'] = 'Ana';
        $form['registration_step2[apellido]'] = 'Pérez';
        $form['registration_step2[dni]'] = '12345678';
        $form['registration_step2[direccion]'] = 'Calle Falsa 123';
        $form['registration_step2[tipoPerfil]'] = 'personal';
        $form['registration_step2[fotoPerfilArchivo]']->upload($png);
        $this->client->submit($form);

        self::assertResponseRedirects();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $persona = $entityManager->getRepository(Persona::class)->findOneBy(['dni' => '12345678']);
        self::assertNotNull($persona);
        $photo = $persona->getFotoPerfil();
        self::assertNotNull($photo);
        self::assertStringStartsWith('/uploads/perfiles/', $photo);
        self::assertFileExists(\dirname(__DIR__, 2).'/public'.$photo);

        $this->removeUploadedPhoto($photo);
        $this->removeTemporaryFile($png);
    }

    public function testDuplicateEmailShowsValidationErrorInHtml(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $existing = new User();
        $existing->setUsername('existente');
        $existing->setEmail('duplicado@example.com');
        $existing->setIsActive(true);
        $existing->setCreatedAt(new \DateTimeImmutable());
        $existing->setPassword($hasher->hashPassword($existing, 'ClaveSegura123!'));
        $entityManager->persist($existing);
        $entityManager->flush();

        $crawler = $this->client->request('GET', '/register/step1');
        $form = $crawler->selectButton('Siguiente Paso')->form();
        $form['registration_step1[username]'] = 'otro';
        $form['registration_step1[email]'] = 'duplicado@example.com';
        $form['registration_step1[plainPassword]'] = 'ClaveSegura123!';

        $crawler = $this->client->submit($form);

        self::assertResponseIsSuccessful();
        self::assertStringContainsString(
            'Ya existe una cuenta registrada con este correo electrónico.',
            $crawler->text(),
        );
    }
}
