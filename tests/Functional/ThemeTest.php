<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Theme\ThemeCatalog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class ThemeTest extends DatabaseWebTestCase
{
    public function testValidThemeIsPersisted(): void
    {
        $user = $this->createUser('theme@example.com');
        $this->client->loginUser($user);

        $this->client->request(
            'POST',
            '/api/user/theme',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CSRF_TOKEN' => $this->themeToken(),
            ],
            json_encode([
                'primary' => '#123456',
                'secondary' => '#abcdef',
                'bg' => '#010203',
                'preset' => 'custom',
                'mode' => 'light',
                'neon' => '#ff00aa',
                'glass' => 35,
                'glow' => 72,
                'aurora' => 41,
                'style' => 'neon',
                'radius' => 88,
            ], \JSON_THROW_ON_ERROR),
        );

        self::assertResponseIsSuccessful();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $saved = $entityManager->find(User::class, $user->getId());
        self::assertNotNull($saved);

        self::assertSame('#123456', $saved->getThemeConfig()['primary']);
        self::assertSame('custom', $saved->getThemeConfig()['preset']);
        self::assertSame('light', $saved->getThemeConfig()['mode']);
        self::assertSame('#ff00aa', $saved->getThemeConfig()['neon']);
        self::assertSame(35, $saved->getThemeConfig()['glass']);
        self::assertSame(72, $saved->getThemeConfig()['glow']);
        self::assertSame(41, $saved->getThemeConfig()['aurora']);
        self::assertSame('neon', $saved->getThemeConfig()['style']);
        self::assertSame(88, $saved->getThemeConfig()['radius']);
    }

    public function testSurfaceStyleAndRadiusAreRendered(): void
    {
        $user = $this->createUser('theme-surface@example.com');
        $user->setThemeConfig([
            'primary' => '#22d3ee',
            'secondary' => '#6366f1',
            'bg' => '#04070d',
            'preset' => 'cian',
            'mode' => 'dark',
            'neon' => '#22d3ee',
            'glass' => 18,
            'glow' => 92,
            'aurora' => 45,
            'style' => 'neon',
            'radius' => 88,
        ]);

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->flush();
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/home');
        self::assertResponseIsSuccessful();

        self::assertSame('neon', $crawler->filter('html')->attr('data-theme-style'));
        self::assertSame('neon', $crawler->filter('#themeStyleInput')->attr('value'));
        self::assertSame('88', $crawler->filter('#themeRadiusInput')->attr('value'));
        self::assertStringContainsString('--fin-radius: 25px', $crawler->html());
        self::assertStringContainsString('--fin-glow-px: 55px', $crawler->html());
        self::assertSame(1, $crawler->filter('[data-theme-style-choice="neon"][aria-pressed="true"]')->count());
    }

    public function testInvalidSurfaceStyleIsRejected(): void
    {
        $this->client->loginUser($this->createUser('theme-style-invalid@example.com'));

        $this->client->request(
            'POST',
            '/api/user/theme',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CSRF_TOKEN' => $this->themeToken(),
            ],
            json_encode(['style' => 'marcipan'], \JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(422);
    }

    public function testSurfaceStylesheetIsLoaded(): void
    {
        $crawler = $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();

        $stylesheets = $crawler->filter('link[rel="stylesheet"]')->each(
            static fn ($node): ?string => $node->attr('href'),
        );
        $themeStylesheets = array_values(array_filter(
            $stylesheets,
            static fn (?string $href): bool => null !== $href && str_contains($href, '/assets/styles/theme-'),
        ));
        self::assertCount(1, $themeStylesheets);

        $css = (string) file_get_contents(\dirname(__DIR__, 2).'/assets/styles/theme.css');
        self::assertStringContainsString('data-theme-style', $css);
        self::assertStringContainsString('--fin-radius', $css);
        self::assertStringContainsString('theme-preset-card', $css);
        self::assertStringContainsString('theme-style-choice', $css);
    }

    public function testRandomThemeEndpointReturnsAValidCombination(): void
    {
        $this->client->loginUser($this->createUser('theme-random@example.com'));

        $this->client->request('GET', '/api/user/theme/random');
        self::assertResponseIsSuccessful();

        $response = json_decode($this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame('aleatoria', $response['preset']);
        self::assertContains($response['style'], ThemeCatalog::STYLE_KEYS);
        self::assertContains($response['mode'], ['dark', 'light']);
        self::assertMatchesRegularExpression('/^#[0-9a-fA-F]{6}$/', $response['primary']);
        self::assertMatchesRegularExpression('/^#[0-9a-fA-F]{6}$/', $response['bg']);
        self::assertGreaterThanOrEqual(0, $response['radius']);
        self::assertLessThanOrEqual(100, $response['radius']);
        self::assertStringContainsString('no-store', $this->client->getResponse()->headers->get('Cache-Control') ?? '');
    }

    public function testPreloadedThemesAndRandomButtonAreRendered(): void
    {
        $this->client->loginUser($this->createUser('theme-catalog@example.com'));

        $crawler = $this->client->request('GET', '/home');
        self::assertResponseIsSuccessful();

        self::assertCount(count(ThemeCatalog::PRESETS), $crawler->filter('[data-theme-preset-card]'));
        self::assertCount(count(ThemeCatalog::STYLE_KEYS), $crawler->filter('[data-theme-style-choice]'));
        self::assertSame(1, $crawler->filter('#randomThemeBtn')->count());
        self::assertSame(1, $crawler->filter('#rangeRadius')->count());

        $firstConfig = $crawler->filter('[data-theme-preset-card]')->first()->attr('data-config');
        self::assertStringContainsString('"style"', $firstConfig);
        self::assertStringContainsString('"radius"', $firstConfig);
    }

    public function testInvalidModeIsRejected(): void
    {
        $this->client->loginUser($this->createUser('theme-mode-invalid@example.com'));

        $this->client->request(
            'POST',
            '/api/user/theme',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CSRF_TOKEN' => $this->themeToken(),
            ],
            json_encode(['mode' => 'sepia'], \JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(422);
    }

    public function testSavedLightModeIsRenderedInTheAppearanceMenu(): void
    {
        $user = $this->createUser('theme-light@example.com');
        $user->setThemeConfig([
            'primary' => '#10b981',
            'secondary' => '#d4af37',
            'bg' => '#f7f4ec',
            'preset' => 'custom',
            'mode' => 'light',
        ]);

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->flush();
        $this->client->loginUser($user);

        $crawler = $this->client->request('GET', '/home');
        self::assertResponseIsSuccessful();

        self::assertSame('light', $crawler->filter('html')->attr('data-theme'));
        self::assertSame('light', $crawler->filter('#themeMode')->attr('value'));
        self::assertSame(1, $crawler->filter('[data-theme-choice="light"][aria-pressed="true"]')->count());
        self::assertSame(1, $crawler->filter('[data-theme-choice="dark"][aria-pressed="false"]')->count());
    }

    public function testInvalidColorIsRejected(): void
    {
        $this->client->loginUser($this->createUser('theme-invalid@example.com'));

        $this->client->request(
            'POST',
            '/api/user/theme',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CSRF_TOKEN' => $this->themeToken(),
            ],
            json_encode(['primary' => 'rojo'], \JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(422);
    }

    public function testMissingCsrfTokenIsRejected(): void
    {
        $this->client->loginUser($this->createUser('theme-csrf@example.com'));

        $this->client->request(
            'POST',
            '/api/user/theme',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['primary' => '#123456'], \JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(403);
    }

    public function testNamedConfigurationCanBeSavedRenderedAndDeleted(): void
    {
        $user = $this->createUser('theme-preset@example.com');
        $this->client->loginUser($user);
        $token = $this->themeToken();

        $this->client->request(
            'POST',
            '/api/user/theme/presets',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CSRF_TOKEN' => $token,
            ],
            json_encode([
                'name' => 'Modo enfoque',
                'config' => [
                    'primary' => '#22d3ee',
                    'secondary' => '#6366f1',
                    'bg' => '#04070d',
                    'preset' => 'custom',
                    'mode' => 'dark',
                    'neon' => '#22d3ee',
                    'glass' => 30,
                    'glow' => 80,
                    'aurora' => 45,
                ],
            ], \JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(201);
        $response = json_decode($this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        $id = $response['id'];
        self::assertIsString($id);
        self::assertMatchesRegularExpression('/^[a-f0-9]{12}$/', $id);

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $savedUser = $entityManager->find(User::class, $user->getId());
        self::assertNotNull($savedUser);
        self::assertSame('#22d3ee', $savedUser->getThemeConfig()['neon']);

        $crawler = $this->client->request('GET', '/home');
        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('[data-preset-card]')->count());
        self::assertStringContainsString('Modo enfoque', $crawler->filter('#themeModal')->html());
        self::assertStringContainsString('#22d3ee', $crawler->filter('[data-preset-card]')->attr('data-config'));

        $this->client->request(
            'DELETE',
            '/api/user/theme/presets/'.$id,
            [],
            [],
            ['HTTP_X_CSRF_TOKEN' => $token],
        );
        self::assertResponseIsSuccessful();

        $crawler = $this->client->request('GET', '/home');
        self::assertSame(0, $crawler->filter('[data-preset-card]')->count());
    }

    public function testPresetRequiresAName(): void
    {
        $this->client->loginUser($this->createUser('theme-preset-invalid@example.com'));

        $this->client->request(
            'POST',
            '/api/user/theme/presets',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_CSRF_TOKEN' => $this->themeToken(),
            ],
            json_encode(['name' => '   ', 'config' => ['mode' => 'dark']], \JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(422);
    }

    private function themeToken(): string
    {
        // El token vive en la sesión de la petición. Se obtiene del HTML que lo
        // renderiza el layout para reutilizar exactamente la misma sesión.
        $crawler = $this->client->request('GET', '/home');
        self::assertResponseIsSuccessful();

        if (1 !== preg_match('/id="themeCsrfToken" value="([^"]+)"/', $crawler->html(), $matches)) {
            self::fail('No se encontró el token CSRF del tema en el layout.');
        }

        return $matches[1];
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
}
