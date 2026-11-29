<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261117220600 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE notification (id INT AUTO_INCREMENT NOT NULL, tipo VARCHAR(40) NOT NULL, titulo VARCHAR(140) NOT NULL, mensaje LONGTEXT NOT NULL, datos JSON DEFAULT NULL, leido TINYINT DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, INDEX IDX_BF5476CAA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE savings_goal (id INT AUTO_INCREMENT NOT NULL, nombre VARCHAR(100) NOT NULL, icono VARCHAR(50) NOT NULL, descripcion LONGTEXT DEFAULT NULL, monto_objetivo NUMERIC(12, 2) NOT NULL, monto_actual NUMERIC(12, 2) DEFAULT \'0.00\' NOT NULL, fecha_objetivo DATE DEFAULT NULL, completada TINYINT DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, account_id INT DEFAULT NULL, INDEX IDX_D3D1CD16A76ED395 (user_id), INDEX IDX_D3D1CD169B6B5FBA (account_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE spending_limit (id INT AUTO_INCREMENT NOT NULL, nombre VARCHAR(80) NOT NULL, periodo VARCHAR(10) NOT NULL, monto_limite NUMERIC(12, 2) NOT NULL, activo TINYINT DEFAULT 1 NOT NULL, alerta_periodo VARCHAR(16) DEFAULT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, category_id INT DEFAULT NULL, INDEX IDX_A8C2C3B3A76ED395 (user_id), INDEX IDX_A8C2C3B312469DE2 (category_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CAA76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE savings_goal ADD CONSTRAINT FK_D3D1CD16A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE savings_goal ADD CONSTRAINT FK_D3D1CD169B6B5FBA FOREIGN KEY (account_id) REFERENCES account (id)');
        $this->addSql('ALTER TABLE spending_limit ADD CONSTRAINT FK_A8C2C3B3A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE spending_limit ADD CONSTRAINT FK_A8C2C3B312469DE2 FOREIGN KEY (category_id) REFERENCES category (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE notification DROP FOREIGN KEY FK_BF5476CAA76ED395');
        $this->addSql('ALTER TABLE savings_goal DROP FOREIGN KEY FK_D3D1CD16A76ED395');
        $this->addSql('ALTER TABLE savings_goal DROP FOREIGN KEY FK_D3D1CD169B6B5FBA');
        $this->addSql('ALTER TABLE spending_limit DROP FOREIGN KEY FK_A8C2C3B3A76ED395');
        $this->addSql('ALTER TABLE spending_limit DROP FOREIGN KEY FK_A8C2C3B312469DE2');
        $this->addSql('DROP TABLE notification');
        $this->addSql('DROP TABLE savings_goal');
        $this->addSql('DROP TABLE spending_limit');
    }
}
