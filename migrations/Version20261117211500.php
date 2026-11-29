<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Renombra "transaction" a "movimiento": transaction es palabra reservada en SQLite
 * y el DQL no la citaba, lo que rompía el entorno de tests. Conserva los datos.
 */
final class Version20261117211500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Renombra la tabla de movimientos para evitar la palabra reservada transaction.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE transaction DROP FOREIGN KEY FK_723705D1A76ED395');
        $this->addSql('ALTER TABLE transaction DROP FOREIGN KEY FK_723705D19B6B5FBA');
        $this->addSql('ALTER TABLE transaction DROP FOREIGN KEY FK_723705D112469DE2');
        $this->addSql('RENAME TABLE transaction TO movimiento');
        $this->addSql('ALTER TABLE movimiento RENAME INDEX UNIQ_723705D1AD43E90E TO UNIQ_C8FF107AAD43E90E');
        $this->addSql('ALTER TABLE movimiento RENAME INDEX IDX_TRANSACTION_FECHA TO IDX_MOVIMIENTO_FECHA');
        $this->addSql('ALTER TABLE movimiento RENAME INDEX IDX_723705D1A76ED395 TO IDX_C8FF107AA76ED395');
        $this->addSql('ALTER TABLE movimiento RENAME INDEX IDX_723705D19B6B5FBA TO IDX_C8FF107A9B6B5FBA');
        $this->addSql('ALTER TABLE movimiento RENAME INDEX IDX_723705D112469DE2 TO IDX_C8FF107A12469DE2');
        $this->addSql('ALTER TABLE movimiento ADD CONSTRAINT FK_C8FF107AA76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE movimiento ADD CONSTRAINT FK_C8FF107A9B6B5FBA FOREIGN KEY (account_id) REFERENCES account (id)');
        $this->addSql('ALTER TABLE movimiento ADD CONSTRAINT FK_C8FF107A12469DE2 FOREIGN KEY (category_id) REFERENCES category (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE movimiento DROP FOREIGN KEY FK_C8FF107AA76ED395');
        $this->addSql('ALTER TABLE movimiento DROP FOREIGN KEY FK_C8FF107A9B6B5FBA');
        $this->addSql('ALTER TABLE movimiento DROP FOREIGN KEY FK_C8FF107A12469DE2');
        $this->addSql('RENAME TABLE movimiento TO transaction');
        $this->addSql('ALTER TABLE transaction RENAME INDEX UNIQ_C8FF107AAD43E90E TO UNIQ_723705D1AD43E90E');
        $this->addSql('ALTER TABLE transaction RENAME INDEX IDX_MOVIMIENTO_FECHA TO IDX_TRANSACTION_FECHA');
        $this->addSql('ALTER TABLE transaction RENAME INDEX IDX_C8FF107AA76ED395 TO IDX_723705D1A76ED395');
        $this->addSql('ALTER TABLE transaction RENAME INDEX IDX_C8FF107A9B6B5FBA TO IDX_723705D19B6B5FBA');
        $this->addSql('ALTER TABLE transaction RENAME INDEX IDX_C8FF107A12469DE2 TO IDX_723705D112469DE2');
        $this->addSql('ALTER TABLE transaction ADD CONSTRAINT FK_723705D1A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE transaction ADD CONSTRAINT FK_723705D19B6B5FBA FOREIGN KEY (account_id) REFERENCES account (id)');
        $this->addSql('ALTER TABLE transaction ADD CONSTRAINT FK_723705D112469DE2 FOREIGN KEY (category_id) REFERENCES category (id)');
    }
}
