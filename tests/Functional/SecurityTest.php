<?php

namespace App\Tests\Functional;

use App\Entity\Auditoria;
use App\Entity\User;
use App\Security\InactiveUserChecker;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;

final class SecurityTest extends DatabaseWebTestCase
{
    public function testAdminRequiresRoleAdmin(): void
    {
        $user = $this->createUser('user@example.com', ['ROLE_USER']);
        $userId = $user->getId();

        $this->client->loginUser($user);
        $this->client->request('GET', '/admin');
        self::assertResponseStatusCodeSame(403);

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $promoted = $entityManager->getRepository(User::class)->find($userId);
        self::assertNotNull($promoted);
        $promoted->setRoles(['ROLE_ADMIN']);
        $entityManager->flush();

        $this->client->loginUser($promoted);
        $this->client->request('GET', '/admin');
        self::assertResponseIsSuccessful();
    }

    public function testLogoutIsPostedWithCsrfToken(): void
    {
        $this->client->loginUser($this->createUser('logout@example.com', ['ROLE_USER']));

        $crawler = $this->client->request('GET', '/home');
        self::assertResponseIsSuccessful();

        self::assertCount(0, $crawler->filter('.sidebar-left form[action="/logout"]'));
        self::assertCount(0, $crawler->filter('#mobileSidebar form[action="/logout"]'));
        $logoutForm = $crawler->filter('#userSidecarMenu form[action="/logout"]');
        self::assertCount(1, $logoutForm);
        self::assertSame('post', $logoutForm->attr('method'));
        self::assertCount(1, $logoutForm->filter('input[name="_csrf_token"]'));
    }

    public function testCsrfFieldsEnableDoubleSubmitProtection(): void
    {
        $crawler = $this->client->request('GET', '/login');
        self::assertCount(1, $crawler->filter('input[name="_csrf_token"][data-controller="csrf-protection"]'));

        $this->client->loginUser($this->createUser('csrf-js@example.com', ['ROLE_USER']));
        $crawler = $this->client->request('GET', '/home');
        self::assertCount(1, $crawler->filter('#userSidecarMenu form[action="/logout"] input[name="_csrf_token"][data-controller="csrf-protection"]'));
    }

    public function testAdminLinkOnlyForAdmins(): void
    {
        $user = $this->createUser('sin-admin@example.com', ['ROLE_USER']);
        $this->client->loginUser($user);
        $this->client->request('GET', '/home');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('a[href="/admin"]');

        $user->setRoles(['ROLE_ADMIN']);
        static::getContainer()->get(EntityManagerInterface::class)->flush();
        $this->client->loginUser($user);
        $this->client->request('GET', '/home');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('a[href="/admin"]');
    }

    public function testInvalidCsrfOnLoginDoesNotAuthenticate(): void
    {
        $this->createUser('csrf@example.com', ['ROLE_USER'], 'ClaveSegura123!');

        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->filter('form[action="/login"]')->form();
        $form['_username'] = 'csrf@example.com';
        $form['_password'] = 'ClaveSegura123!';
        $form['_csrf_token'] = 'token-invalido';

        $this->client->submit($form);
        self::assertResponseRedirects('/login');

        $crawler = $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[role="alert"]');
    }

    public function testDoubleSubmitTokenIsAcceptedWhenRequired(): void
    {
        $this->createUser('doble@example.com', ['ROLE_USER'], 'ClaveSegura123!', 'DobleUsuario');

        // Simula una sesión donde el navegador ya demostró que usa doble envío.
        $this->client->request('GET', '/login');
        $session = static::getContainer()->get('session.factory')->createSession();
        $session->set('csrf-token', 2);
        $session->save();
        $this->client->getCookieJar()->set(new Cookie($session->getName(), $session->getId()));

        // Sin la cookie del doble envío debe fallar, aunque llegue el token "authenticate".
        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->filter('form[action="/login"]')->form();
        $form['_username'] = 'DobleUsuario';
        $form['_password'] = 'ClaveSegura123!';
        $this->client->submit($form);
        self::assertResponseRedirects('/login');

        // Con la cookie y el campo coincidentes, el mismo login debe funcionar.
        $token = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
        $this->client->getCookieJar()->set(new Cookie('csrf-token_'.$token, 'csrf-token'));

        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->filter('form[action="/login"]')->form();
        $form['_username'] = 'DobleUsuario';
        $form['_password'] = 'ClaveSegura123!';
        $form['_csrf_token'] = $token;
        $this->client->submit($form);
        self::assertResponseRedirects('/home');
    }

    public function testSuccessfulLoginIsWrittenToAuditoria(): void
    {
        $this->createUser('audit@example.com', ['ROLE_USER'], 'ClaveSegura123!');

        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->filter('form[action="/login"]')->form();
        $form['_username'] = 'audit@example.com';
        $form['_password'] = 'ClaveSegura123!';

        $this->client->submit($form);
        self::assertResponseRedirects('/home');

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $audit = $entityManager->getRepository(Auditoria::class)->findOneBy(['accion' => 'LOGIN']);

        self::assertNotNull($audit);
        self::assertSame('User', $audit->getEntidadAfectada());
        self::assertNotNull($audit->getFechaHora());
        self::assertNotNull($audit->getUser());
    }

    public function testLoginWithUsernameWorks(): void
    {
        $this->createUser('usuario@example.com', ['ROLE_USER'], 'ClaveSegura123!', 'MiUsuario');

        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->filter('form[action="/login"]')->form();
        $form['_username'] = 'MiUsuario';
        $form['_password'] = 'ClaveSegura123!';

        $this->client->submit($form);
        self::assertResponseRedirects('/home');
    }

    public function testInactiveAccountsAreRejectedByTheUserChecker(): void
    {
        $user = $this->createUser('inactivo@example.com', ['ROLE_USER']);
        $user->setIsActive(false);

        $checker = static::getContainer()->get(InactiveUserChecker::class);

        $this->expectException(CustomUserMessageAuthenticationException::class);
        $checker->checkPreAuth($user);
    }

    /** @param list<string> $roles */
    private function createUser(string $email, array $roles, string $password = 'ClaveSegura123!', ?string $username = null): User
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail($email);
        $user->setUsername($username ?? $email);
        $user->setRoles($roles);
        $user->setIsActive(true);
        $user->setCreatedAt(new \DateTimeImmutable());
        $user->setPassword($hasher->hashPassword($user, $password));

        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }
}
