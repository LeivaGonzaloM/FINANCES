<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Agrega la configuración recurrente de los atajos: día de vencimiento, aviso
 * previo, registro automático, estado activo y marcadores por período.
 */
final class Version20261127180514 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Convierte los atajos en suscripciones recurrentes con avisos y registro automático';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE atajo ADD dia INT DEFAULT 1 NOT NULL, ADD activo TINYINT DEFAULT 1 NOT NULL, ADD auto_registrar TINYINT DEFAULT 0 NOT NULL, ADD aviso_dias INT DEFAULT 3 NOT NULL, ADD ultimo_aviso_periodo VARCHAR(16) DEFAULT NULL, ADD ultimo_registro_periodo VARCHAR(16) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE atajo DROP dia, DROP activo, DROP auto_registrar, DROP aviso_dias, DROP ultimo_aviso_periodo, DROP ultimo_registro_periodo');
    }
}
