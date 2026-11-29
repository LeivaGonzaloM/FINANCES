<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261117205524 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Crea la tabla de atajos de movimientos por usuario.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE shortcut (id INT AUTO_INCREMENT NOT NULL, nombre VARCHAR(80) NOT NULL, icono VARCHAR(50) NOT NULL, tipo VARCHAR(20) NOT NULL, monto NUMERIC(10, 2) NOT NULL, descripcion LONGTEXT DEFAULT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL, user_id INT NOT NULL, account_id INT NOT NULL, category_id INT DEFAULT NULL, INDEX IDX_2EF83F9CA76ED395 (user_id), INDEX IDX_2EF83F9C9B6B5FBA (account_id), INDEX IDX_2EF83F9C12469DE2 (category_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE shortcut ADD CONSTRAINT FK_2EF83F9CA76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE shortcut ADD CONSTRAINT FK_2EF83F9C9B6B5FBA FOREIGN KEY (account_id) REFERENCES account (id)');
        $this->addSql('ALTER TABLE shortcut ADD CONSTRAINT FK_2EF83F9C12469DE2 FOREIGN KEY (category_id) REFERENCES category (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE shortcut DROP FOREIGN KEY FK_2EF83F9CA76ED395');
        $this->addSql('ALTER TABLE shortcut DROP FOREIGN KEY FK_2EF83F9C9B6B5FBA');
        $this->addSql('ALTER TABLE shortcut DROP FOREIGN KEY FK_2EF83F9C12469DE2');
        $this->addSql('DROP TABLE shortcut');
    }
}
