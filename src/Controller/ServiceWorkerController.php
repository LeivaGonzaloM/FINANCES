<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Sirve el service worker con una versión derivada del código real de la app.
 * Así, cualquier cambio en assets, plantillas o PHP modifica el script y el
 * navegador instala la nueva versión sin que el usuario reinstale la PWA.
 */
final class ServiceWorkerController extends AbstractController
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    #[Route('/sw.js', name: 'app_service_worker', methods: ['GET'])]
    public function __invoke(): Response
    {
        // El código vive fuera de public/ para que el servidor no sirva un
        // archivo estático y se omita este controlador: la versión debe
        // recalcularse en cada despliegue.
        $source = (string) file_get_contents($this->projectDir.'/resources/sw/sw.js');
        $version = $this->buildVersion();

        $script = preg_replace(
            "/const CACHE_NAME = 'finances-pwa-[^']+';/",
            "const CACHE_NAME = 'finances-pwa-{$version}';",
            $source,
            1,
        );
        $script ??= $source;

        return new Response($script, Response::HTTP_OK, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Service-Worker-Allowed' => '/',
        ]);
    }

    private function buildVersion(): string
    {
        $fingerprint = [];
        $roots = [
            $this->projectDir.'/assets',
            $this->projectDir.'/resources/sw',
            $this->projectDir.'/src',
            $this->projectDir.'/templates',
        ];

        foreach ($roots as $root) {
            if (!is_dir($root)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $fingerprint[] = str_replace($this->projectDir, '', $file->getPathname()).':'.$file->getMTime();
                }
            }
        }

        sort($fingerprint);

        return substr(hash('sha256', implode('|', $fingerprint)), 0, 12);
    }
}
