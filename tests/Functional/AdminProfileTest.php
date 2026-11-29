<?php

namespace App\Tests\Functional;

use App\Entity\Persona;
use App\Entity\User;
use App\Tests\Support\UploadedImageTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * El perfil del back office es propio: edita al administrador y su persona,
 * cambia credenciales y acepta una imagen subida desde el dispositivo.
 */
final class AdminProfileTest extends DatabaseWebTestCase
{
    use UploadedImageTrait;

    public function testAdminCanEditEveryOwnProfileFieldAndUploadPhoto(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        [$user, $persona] = $this->createAdmin($entityManager, $hasher);
        $userId = $user->getId();
        $personaId = $persona->getId();
        $previousHash = $user->getPassword();
        $png = $this->createTemporaryPng('admin-profile');

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/admin/perfil');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('body[data-finances-admin="true"]')->count());
        self::assertSame(1, $crawler->filter('input[type="file"][name="admin_profile[fotoPerfilArchivo]"]')->count());
        self::assertStringContainsString('Mi perfil', $crawler->text());

        $form = $crawler->filter('form[action="/admin/perfil"]')->form();
        $form['admin_profile[email]'] = 'admin-editado@example.com';
        $form['admin_profile[username]'] = 'admin-editado';
        $form['admin_profile[newPassword]'] = 'ClaveNueva123!';
        $form['admin_profile[repeatPassword]'] = 'ClaveNueva123!';
        $form['admin_profile[nombre]'] = 'Ana';
        $form['admin_profile[apellido]'] = 'Admin';
        $form['admin_profile[dni]'] = '99887766';
        $form['admin_profile[telefono]'] = '+54 9 11 2222-3333';
        $form['admin_profile[direccion]'] = 'Av. del Libertador 1000';
        $form['admin_profile[tipoPerfil]'] = 'empresarial';
        $form['admin_profile[razonSocial]'] = 'FINANCE$ SRL';
        $form['admin_profile[fotoPerfil]'] = '';
        $form['admin_profile[fotoPerfilArchivo]']->upload($png);

        $this->client->submit($form);

        self::assertResponseRedirects('/admin/perfil');
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Tu perfil de administrador se actualizó correctamente.');

        $entityManager->clear();
        $updatedUser = $entityManager->find(User::class, $userId);
        $updatedPersona = $entityManager->find(Persona::class, $personaId);
        self::assertNotNull($updatedUser);
        self::assertNotNull($updatedPersona);
        self::assertSame('admin-editado@example.com', $updatedUser->getEmail());
        self::assertSame('admin-editado', $updatedUser->getUsername());
        self::assertTrue($hasher->isPasswordValid($updatedUser, 'ClaveNueva123!'));
        self::assertNotSame($previousHash, $updatedUser->getPassword());
        self::assertSame('Ana', $updatedPersona->getNombre());
        self::assertSame('Av. del Libertador 1000', $updatedPersona->getDireccion());
        self::assertSame('empresarial', $updatedPersona->getTipoPerfil());
        self::assertSame('FINANCE$ SRL', $updatedPersona->getRazonSocial());

        $photo = $updatedPersona->getFotoPerfil();
        self::assertNotNull($photo);
        self::assertStringStartsWith('/uploads/perfiles/', $photo);
        self::assertFileExists(\dirname(__DIR__, 2).'/public'.$photo);
        self::assertStringContainsString($photo, $crawler->filter('img.admin-profile-avatar')->attr('src'));

        $this->removeUploadedPhoto($photo);
        $this->removeTemporaryFile($png);
    }

    public function testPasswordMismatchKeepsProfileOpenWithAnError(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        [$user] = $this->createAdmin($entityManager, $hasher);

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/admin/perfil');
        $form = $crawler->filter('form[action="/admin/perfil"]')->form();
        $form['admin_profile[newPassword]'] = 'ClaveNueva123!';
        $form['admin_profile[repeatPassword]'] = 'OtraClave123!';

        $crawler = $this->client->submit($form);

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Las contraseñas no coinciden.', $crawler->text());
    }

    /**
     * @return array{User, Persona}
     */
    private function createAdmin(EntityManagerInterface $entityManager, UserPasswordHasherInterface $hasher): array
    {
        $user = new User();
        $user->setEmail('admin-perfil@example.com');
        $user->setUsername('admin-perfil');
        $user->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
        $user->setIsActive(true);
        $user->setCreatedAt(new \DateTimeImmutable());
        $user->setPassword($hasher->hashPassword($user, 'ClaveSegura123!'));

        $persona = new Persona();
        $persona->setNombre('Gonzalo');
        $persona->setApellido('Leiva');
        $persona->setDni('30111222');
        $persona->setDireccion('Calle Falsa 123');
        $persona->setTipoPerfil('personal');
        $persona->setUser($user);
        $user->setPersona($persona);

        $entityManager->persist($user);
        $entityManager->persist($persona);
        $entityManager->flush();

        return [$user, $persona];
    }
}
