<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Yaml\Yaml;

final class PublicPagesTest extends WebTestCase
{
    public function testLandingLoginAndRegistrationPagesArePublic(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('.hero-actions')->count());
        self::assertSame(1, $crawler->filter('.hero-actions .btnInstallPwaTrigger')->count());
        self::assertSame(1, $crawler->filter('.hero-actions #heroMoneyBox .money-option-btn[href="/login"]')->count());
        self::assertStringContainsString('Ingresar al Sitio', $crawler->html());
        self::assertStringContainsString('Descargar App', $crawler->html());

        $client->request('GET', '/login');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="_username"]');
        self::assertSelectorExists('input[name="_password"]');
        self::assertSelectorExists('input[name="_csrf_token"]');

        $client->request('GET', '/register/step1');
        self::assertResponseIsSuccessful();
    }

    public function testContactFormLimiterBlocksRepeatedSubmissions(): void
    {
        $limiter = static::getContainer()->get('limiter.contact_form');
        $clientIp = 'rate-limit-test-'.bin2hex(random_bytes(4));

        for ($attempt = 0; $attempt < 3; ++$attempt) {
            self::assertTrue($limiter->create($clientIp)->consume()->isAccepted());
        }
        self::assertFalse($limiter->create($clientIp)->consume()->isAccepted());
    }

    public function testImportmapAndServiceWorkerAreRendered(): void
    {
        $client = static::createClient();

        $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        $html = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('type="importmap"', $html);
        self::assertStringContainsString('assets/app', $html);
        self::assertStringContainsString('/sw.js', $html);
        self::assertStringContainsString('manifest.json', $html);
        self::assertStringContainsString('apple-touch-icon', $html);
        self::assertStringContainsString('apple-mobile-web-app-capable', $html);
    }

    public function testPwaManifestIconsAndOfflinePageAreReadyForDeploy(): void
    {
        $public = dirname(__DIR__, 2).'/public';

        self::assertFileExists($public.'/manifest.json');
        $manifest = json_decode((string) file_get_contents($public.'/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('FINANCE$', $manifest['short_name']);
        self::assertSame('standalone', $manifest['display']);
        self::assertSame('/home', $manifest['start_url']);
        self::assertContains('192x192', array_column($manifest['icons'], 'sizes'));
        self::assertContains('512x512', array_column($manifest['icons'], 'sizes'));
        self::assertContains('image/png', array_column($manifest['icons'], 'type'));

        foreach (['apple-touch-icon.png' => 180, 'icon-192.png' => 192, 'icon-512.png' => 512] as $file => $expectedSize) {
            $path = $public.'/icons/'.$file;
            self::assertFileExists($path);
            $dimensions = getimagesize($path);
            self::assertNotFalse($dimensions);
            self::assertSame($expectedSize, $dimensions[0]);
            self::assertSame($expectedSize, $dimensions[1]);
        }

        self::assertStringContainsString('Sin conexión', (string) file_get_contents($public.'/offline.html'));
        self::assertSame('ok', trim((string) file_get_contents($public.'/health.txt')));
        $serviceWorker = (string) file_get_contents(\dirname(__DIR__, 2).'/resources/sw/sw.js');
        self::assertMatchesRegularExpression('/finances-pwa-(v\d+|[a-f0-9]{12})/', $serviceWorker);
        self::assertStringContainsString('PUBLIC_PAGES', $serviceWorker);
        self::assertStringContainsString('STATIC_DESTINATIONS', $serviceWorker);
        self::assertStringContainsString('CACHEABLE_EXTERNAL_HOSTS', $serviceWorker);
    }

    public function testTraditionalFormsAreNotInterceptedByTurbo(): void
    {
        $appJs = (string) file_get_contents(dirname(__DIR__, 2).'/assets/app.js');

        self::assertStringContainsString("import { setFormMode } from '@hotwired/turbo'", $appJs);
        self::assertStringContainsString("setFormMode('optin')", $appJs);
    }

    public function testProtectedPagesRedirectAnonymousVisitorsToLogin(): void
    {
        $client = static::createClient();

        $client->request('GET', '/home');
        self::assertResponseRedirects('/login');

        $client->request('GET', '/admin');
        self::assertResponseRedirects('/login');
    }

    public function testDockerAndRenderDeploymentFilesArePresent(): void
    {
        $root = \dirname(__DIR__, 2);

        self::assertFileExists($root.'/Dockerfile');
        self::assertFileExists($root.'/docker-compose.yml');
        self::assertFileExists($root.'/docker/entrypoint.sh');
        self::assertFileExists($root.'/docker/bootstrap_admin.php');
        self::assertFileExists($root.'/docker/nginx.conf.template');
        self::assertFileExists($root.'/docker/supervisord.conf');

        $render = Yaml::parseFile($root.'/render.yaml');
        $service = $render['services'][0] ?? [];

        self::assertSame('docker', $service['runtime'] ?? null);
        self::assertSame('free', $service['plan'] ?? null);
        self::assertSame('/health.txt', $service['healthCheckPath'] ?? null);
    }
}
