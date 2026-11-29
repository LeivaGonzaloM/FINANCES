<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Consistencia de esquema: tabla account, unicidades, defaults y theme_config.
 */
final class Version20261117200814 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Normaliza account, añade theme_config, unicidades y defaults.';
    }

    public function up(Schema $schema): void
    {
        // En entornos nuevos theme_config no existe; en local ya fue parcheada a mano.
        $this->addSql("SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE `user` ADD `theme_config` JSON DEFAULT NULL', 'SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user' AND COLUMN_NAME = 'theme_config')");
        $this->addSql('PREPARE stmt FROM @sql');
        $this->addSql('EXECUTE stmt');
        $this->addSql('DEALLOCATE PREPARE stmt');

        // Renombramos conservando los datos y alineamos los nombres de índices/FK.
        $this->addSql('ALTER TABLE accout DROP FOREIGN KEY FK_C3C09CA7A76ED395');
        $this->addSql('ALTER TABLE accout DROP INDEX IDX_C3C09CA7A76ED395');
        $this->addSql('RENAME TABLE accout TO account');
        $this->addSql('ALTER TABLE account ADD INDEX IDX_7D3656A4A76ED395 (user_id)');
        $this->addSql('ALTER TABLE account ADD CONSTRAINT FK_7D3656A4A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');

        $this->addSql('ALTER TABLE transaction CHANGE fecha fecha DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL, CHANGE sincronizado sincronizado TINYINT DEFAULT 0 NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_723705D1AD43E90E ON transaction (uuid_offline)');
        $this->addSql('CREATE INDEX IDX_TRANSACTION_FECHA ON transaction (fecha)');

        $this->addSql('ALTER TABLE user CHANGE is_active is_active TINYINT DEFAULT 1 NOT NULL, CHANGE created_at created_at DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_IDENTIFIER_USERNAME ON user (username)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_IDENTIFIER_USERNAME ON user');
        $this->addSql('ALTER TABLE user CHANGE is_active is_active TINYINT NOT NULL, CHANGE created_at created_at DATETIME NOT NULL');

        $this->addSql('DROP INDEX IDX_TRANSACTION_FECHA ON transaction');
        $this->addSql('DROP INDEX UNIQ_723705D1AD43E90E ON transaction');
        $this->addSql('ALTER TABLE transaction CHANGE fecha fecha DATETIME NOT NULL, CHANGE sincronizado sincronizado TINYINT NOT NULL');

        $this->addSql('ALTER TABLE account DROP FOREIGN KEY FK_7D3656A4A76ED395');
        $this->addSql('ALTER TABLE account DROP INDEX IDX_7D3656A4A76ED395');
        $this->addSql('RENAME TABLE account TO accout');
        $this->addSql('ALTER TABLE accout ADD INDEX IDX_C3C09CA7A76ED395 (user_id)');
        $this->addSql('ALTER TABLE accout ADD CONSTRAINT FK_C3C09CA7A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
    }
}
