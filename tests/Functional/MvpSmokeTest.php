<?php

namespace App\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Verificación global del MVP: pantallas, filtros y back office responden con
 * la chrome compartida y sin errores.
 */
final class MvpSmokeTest extends DatabaseWebTestCase
{
    public function testEveryAuthenticatedScreenAndFilterResponds(): void
    {
        $this->client->loginUser($this->createUser('mvp-user@example.com'));

        $urls = [
            '/home',
            '/home?periodo=dia',
            '/home?periodo=mes',
            '/home?periodo=anio',
            '/home?periodo=todo',
            '/movimientos',
            '/movimientos?tipo=gasto&q=na',
            '/cuentas',
            '/atajos',
            '/limites',
            '/limites?estado=activos',
            '/limites?estado=superados',
            '/limites?estado=pausados',
            '/ahorros',
            '/ahorros?estado=en_curso',
            '/ahorros?estado=completados',
            '/notificaciones',
            '/notificaciones?filtro=sin_leer',
            '/notificaciones?filtro=contacto',
            '/notificaciones?filtro=limite',
            '/notificaciones?filtro=ahorro',
            '/reportes',
            '/perfil',
            '/cuentas/nueva',
            '/atajos/nuevo',
            '/limites/nuevo',
            '/ahorros/nuevo',
        ];

        foreach ($urls as $url) {
            $crawler = $this->client->request('GET', $url);
            self::assertResponseIsSuccessful(sprintf('La pantalla %s debe responder.', $url));
            self::assertSame(1, $crawler->filter('.dashboard-layout .main-dashboard')->count(), $url);
            self::assertSame(1, $crawler->filter('.sidebar-left nav[data-controller="sidebar"]')->count(), $url);
            self::assertSame(1, $crawler->filter('a[aria-label="Centro de notificaciones"] i.bi-bell-fill')->count(), $url);
            self::assertSame(3, $crawler->filter('#userSidecarMenu .sidecar-metric')->count(), $url);
            self::assertSame(1, $crawler->filter('#userSidecarMenu .sidecar-sparkline svg')->count(), $url);
            self::assertSame(1, $crawler->filter('link[rel="icon"][href*="/favicon.ico?v="]')->count(), $url);
        }
    }

    public function testAdminBackendRespondsAndIsRestricted(): void
    {
        $this->client->loginUser($this->createUser('mvp-admin@example.com', ['ROLE_USER', 'ROLE_ADMIN']));

        $urls = [
            '/admin',
            '/admin/perfil',
            '/admin/account',
            '/admin/category',
            '/admin/transaction',
            '/admin/spending-limit',
            '/admin/savings-goal',
            '/admin/notification',
            '/admin/persona',
            '/admin/auditoria',
            '/admin/user',
        ];

        foreach ($urls as $url) {
            $crawler = $this->client->request('GET', $url);
            self::assertResponseIsSuccessful(sprintf('El back office %s debe responder.', $url));
            self::assertSelectorExists('body[data-finances-admin="true"]');
            self::assertSelectorExists('.admin-home-button[href="/home"]');
            self::assertSame(1, $crawler->filter('link[rel="icon"][href*="/favicon.ico?v="]')->count(), $url);
            self::assertSame(1, $crawler->filter('link[rel="shortcut icon"][href*="/favicon.ico?v="]')->count(), $url);
        }

        $crawler = $this->client->request('GET', '/admin');
        self::assertSelectorExists('.admin-hero .admin-btn-gold[href="/home"]');
        self::assertSelectorExists('.admin-hero .admin-btn-glass[href="/admin/perfil"]');
        self::assertSelectorExists('.admin-nav .admin-nav-link[href="/admin/perfil"]');
        self::assertSelectorExists('.admin-nav .admin-nav-link-site[href="/home"]');
        self::assertSelectorExists('.admin-mobile-brand .admin-nav-gem');
        self::assertSame(1, $crawler->filter('.admin-nav .dropdown-settings')->count());
        self::assertSame(1, $crawler->filter('.responsive-header .dropdown-settings')->count());
        self::assertSame(2, $crawler->filter('.dropdown-settings')->count(), 'No debe renderizarse el selector de ajustes del layout padre.');
        self::assertSelectorExists('.admin-mobile-action[href="/admin/perfil"]');
        self::assertSelectorExists('.admin-sidebar-brand-copy');
        self::assertSelectorExists('link[rel="stylesheet"][href*="admin"]');
        self::assertSame(4, $crawler->filter('.admin-stat-card')->count());
        self::assertSame(11, $crawler->filter('.admin-module-card')->count());

        $crawler = $this->client->request('GET', '/admin/persona/new');
        self::assertSame(1, $crawler->filter('input[type="file"][name*="fotoPerfil"]')->count());

        $this->client->loginUser($this->createUser('mvp-normal@example.com'));
        foreach ($urls as $url) {
            $this->client->request('GET', $url);
            self::assertResponseStatusCodeSame(403, sprintf('Un usuario normal no debe entrar a %s.', $url));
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
}
