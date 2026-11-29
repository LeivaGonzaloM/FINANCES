<?php

namespace App\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class UserMenuOverlayTest extends DatabaseWebTestCase
{
    public function testUserMenuIsPortaledAboveTheDashboardContent(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail('menu-overlay@example.com');
        $user->setUsername('menu-overlay@example.com');
        $user->setRoles(['ROLE_USER']);
        $user->setIsActive(true);
        $user->setCreatedAt(new \DateTimeImmutable());
        $user->setPassword($hasher->hashPassword($user, 'ClaveSegura123!'));
        $entityManager->persist($user);
        $entityManager->flush();

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/home');
        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('#userSidecarMenu')->count());

        // El layout mueve el menú a <body> en cada visita Turbo y lo ancla con
        // una regla de seguridad para que ningún contenedor lo deje debajo.
        $scripts = $crawler->filter('script')->each(
            static fn ($node): string => (string) $node->text(),
        );
        $layoutScript = implode("\n", $scripts);
        self::assertStringContainsString('function ensureUserSidecarPortal()', $layoutScript);
        self::assertStringContainsString('document.body.appendChild(menu)', $layoutScript);
        self::assertStringContainsString("document.addEventListener('turbo:load', ensureUserSidecarPortal)", $layoutScript);
        self::assertStringContainsString("document.addEventListener('turbo:before-visit', closeUserSidecar)", $layoutScript);
        self::assertStringContainsString("addEventListener('scroll', closeUserSidecar", $layoutScript);

        $css = (string) file_get_contents(\dirname(__DIR__, 2).'/assets/styles/menu-futuristic.css');
        self::assertStringContainsString('body > #userSidecarMenu', $css);
        self::assertStringContainsString('position: fixed !important;', $css);
        self::assertStringContainsString('z-index: 2000 !important;', $css);
        self::assertStringContainsString('max-height: calc(100vh - 1.5rem);', $css);
    }
}
