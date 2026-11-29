<?php

namespace App\Tests\Functional;

use App\Service\CatalogSeeder;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Base de tests funcionales con una base SQLite propia y vacía en cada prueba.
 *
 * Nunca se usa la BD de desarrollo: ver .env.test.
 */
abstract class DatabaseWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $databaseFile = \dirname(__DIR__, 2).'/var/data_test.db';
        if (is_file($databaseFile)) {
            unlink($databaseFile);
        }

        $this->client = static::createClient();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();

        (new SchemaTool($entityManager))->createSchema($metadata);

        // Los formularios y validadores leen los catálogos por código.
        static::getContainer()->get(CatalogSeeder::class)->seed();
    }
}
