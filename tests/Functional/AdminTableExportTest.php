<?php

namespace App\Tests\Functional;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AdminTableExportTest extends DatabaseWebTestCase
{
    /**
     * @return list<string>
     */
    private static function tableSlugs(): array
    {
        return [
            'account',
            'auditoria',
            'category',
            'currency',
            'notification',
            'persona',
            'savings-goal',
            'spending-limit',
            'transaction',
            'user',
            'wallet-type',
        ];
    }

    public function testEveryAdminTableShowsExcelAndPdfButtons(): void
    {
        $this->client->loginUser($this->createUser('export-buttons@example.com', ['ROLE_USER', 'ROLE_ADMIN']));

        foreach (self::tableSlugs() as $table) {
            $crawler = $this->client->request('GET', '/admin/'.$table);
            self::assertResponseIsSuccessful(sprintf('El índice %s debe responder.', $table));
            self::assertSame(1, $crawler->filter('a[data-action-name="export_excel"]')->count(), $table);
            self::assertSame(1, $crawler->filter('a[data-action-name="export_pdf"]')->count(), $table);
        }

        $crawler = $this->client->request('GET', '/admin/account');
        $this->client->click($crawler->filter('a[data-action-name="export_excel"]')->link());
        self::assertResponseIsSuccessful();
        self::assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $this->client->getResponse()->headers->get('Content-Type'),
        );
    }

    public function testAdminCanDownloadEveryTableAsExcel(): void
    {
        $this->client->loginUser($this->createUser('export-xlsx@example.com', ['ROLE_USER', 'ROLE_ADMIN']));

        foreach (self::tableSlugs() as $table) {
            $this->client->request('GET', '/admin/exportar/'.$table.'/xlsx');

            $response = $this->client->getResponse();
            self::assertResponseIsSuccessful($table);
            self::assertSame(
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                $response->headers->get('Content-Type'),
                $table,
            );
            self::assertStringContainsString('finance-admin-'.$table, (string) $response->headers->get('Content-Disposition'));
            self::assertStringStartsWith("PK\x03\x04", $response->getContent(), $table);
        }
    }

    public function testAdminCanDownloadPdfAndStandardUserCannotExport(): void
    {
        $this->client->loginUser($this->createUser('export-pdf@example.com', ['ROLE_USER', 'ROLE_ADMIN']));
        $this->client->request('GET', '/admin/exportar/transaction/pdf');

        self::assertResponseIsSuccessful();
        self::assertSame('application/pdf', $this->client->getResponse()->headers->get('Content-Type'));
        self::assertStringStartsWith('%PDF-', (string) $this->client->getResponse()->getContent());

        $this->client->loginUser($this->createUser('export-denied@example.com'));
        $this->client->request('GET', '/admin/exportar/transaction/xlsx');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/admin/exportar/transaction/pdf');
        self::assertResponseStatusCodeSame(403);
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
