<?php

namespace App\Tests\Functional;

use App\Entity\Persona;
use App\Entity\User;
use App\Tests\Support\UploadedImageTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class ProfileTest extends DatabaseWebTestCase
{
    use UploadedImageTrait;

    public function testProfilePageAllowsEditingOwnPersonalData(): void
    {
        $user = $this->createUserWithPersona('perfil@example.com');
        $persona = $user->getPersona();
        self::assertNotNull($persona);
        $personaId = $persona->getId();

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/perfil');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('form[action="/perfil"]')->count());
        self::assertSame('Gonzalo', $crawler->filter('#registration_step2_nombre')->attr('value'));

        $form = $crawler->filter('form[action="/perfil"]')->form();
        $form['registration_step2[nombre]'] = 'Nombre actualizado';
        $form['registration_step2[apellido]'] = 'Apellido actualizado';
        $form['registration_step2[dni]'] = '30111222';
        $form['registration_step2[telefono]'] = '+54 9 11 5555-5555';
        $form['registration_step2[direccion]'] = 'Av. Siempreviva 742';
        $form['registration_step2[tipoPerfil]'] = 'personal';
        $form['registration_step2[razonSocial]'] = '';
        $form['registration_step2[fotoPerfil]'] = '';

        $this->client->submit($form);

        self::assertResponseRedirects('/perfil');
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Tus datos personales se actualizaron correctamente.');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $updatedPersona = $entityManager->find(Persona::class, $personaId);
        self::assertNotNull($updatedPersona);
        self::assertSame('Nombre actualizado', $updatedPersona->getNombre());
        self::assertSame('Apellido actualizado', $updatedPersona->getApellido());
    }

    public function testProfilePageCanUploadPhotoFromDevice(): void
    {
        $user = $this->createUserWithPersona('foto-perfil@example.com');
        $persona = $user->getPersona();
        self::assertNotNull($persona);
        $personaId = $persona->getId();
        $png = $this->createTemporaryPng('front-profile');

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/perfil');
        self::assertSame(1, $crawler->filter('input[type="file"][name="registration_step2[fotoPerfilArchivo]"]')->count());

        $form = $crawler->filter('form[action="/perfil"]')->form();
        $form['registration_step2[fotoPerfilArchivo]']->upload($png);
        $this->client->submit($form);

        self::assertResponseRedirects('/perfil');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $updated = $entityManager->find(Persona::class, $personaId);
        self::assertNotNull($updated);
        $photo = $updated->getFotoPerfil();
        self::assertNotNull($photo);
        self::assertStringStartsWith('/uploads/perfiles/', $photo);
        self::assertFileExists(\dirname(__DIR__, 2).'/public'.$photo);

        $this->removeUploadedPhoto($photo);
        $this->removeTemporaryFile($png);
    }

    public function testProfilePageRequiresAuthentication(): void
    {
        $this->client->request('GET', '/perfil');

        self::assertResponseRedirects('/login');
    }

    private function createUserWithPersona(string $email): User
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

        $persona = new Persona();
        $persona->setNombre('Gonzalo');
        $persona->setApellido('Leiva');
        $persona->setDni('30111222');
        $persona->setTelefono('+54 9 11 4444-4444');
        $persona->setDireccion('Calle Falsa 123');
        $persona->setTipoPerfil('personal');
        $persona->setUser($user);
        $user->setPersona($persona);

        $entityManager->persist($user);
        $entityManager->persist($persona);
        $entityManager->flush();

        return $user;
    }
}
