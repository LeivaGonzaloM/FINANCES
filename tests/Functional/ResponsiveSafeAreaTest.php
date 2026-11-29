<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ResponsiveSafeAreaTest extends WebTestCase
{
    public function testPwaCssKeepsTopbarBelowIphoneStatusBar(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('meta[name="viewport"][content*="viewport-fit=cover"]');

        $stylesheets = $crawler->filter('link[rel="stylesheet"]')->each(
            static fn ($node): ?string => $node->attr('href'),
        );
        $safeAreaStylesheets = array_values(array_filter(
            $stylesheets,
            static fn (?string $href): bool => null !== $href && str_contains($href, '/assets/styles/safe-area-'),
        ));

        self::assertCount(1, $safeAreaStylesheets, 'La hoja de zonas seguras debe cargarse en todas las páginas.');

        // AssetMapper sirve el CSS como StreamedResponse; el cuerpo no está
        // disponible en el cliente de pruebas, así que se valida el archivo fuente.
        $client->request('GET', $safeAreaStylesheets[0]);
        self::assertResponseIsSuccessful();

        $css = (string) file_get_contents(__DIR__.'/../../assets/styles/safe-area.css');
        self::assertStringContainsString('env(safe-area-inset-top)', $css);
        self::assertStringContainsString('calc(env(safe-area-inset-top) + 0.65rem)', $css);
        self::assertStringContainsString('env(safe-area-inset-bottom)', $css);
        self::assertStringContainsString('@media (max-width: 575.98px)', $css);
    }
}
