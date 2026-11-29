<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Traduce al español los nombres de tablas, columnas e índices conservando los datos.
 *
 * El diff automático proponía DROP/CREATE; esta migración usa RENAME TABLE y CHANGE COLUMN
 * para no perder usuarios, personas ni auditorías.
 */
final class Version20261119224603 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Renombra tablas y columnas de inglés a español conservando los datos';
    }

    public function up(Schema $schema): void
    {
        // 1. Se liberan las FK antes de renombrar tablas y columnas.
        $this->addSql('ALTER TABLE `account` DROP FOREIGN KEY FK_7D3656A4A76ED395');
        $this->addSql('ALTER TABLE `category` DROP FOREIGN KEY FK_64C19C1A76ED395');
        $this->addSql('ALTER TABLE `notification` DROP FOREIGN KEY FK_BF5476CAA76ED395');
        $this->addSql('ALTER TABLE `savings_goal` DROP FOREIGN KEY FK_D3D1CD169B6B5FBA');
        $this->addSql('ALTER TABLE `savings_goal` DROP FOREIGN KEY FK_D3D1CD16A76ED395');
        $this->addSql('ALTER TABLE `shortcut` DROP FOREIGN KEY FK_2EF83F9C12469DE2');
        $this->addSql('ALTER TABLE `shortcut` DROP FOREIGN KEY FK_2EF83F9C9B6B5FBA');
        $this->addSql('ALTER TABLE `shortcut` DROP FOREIGN KEY FK_2EF83F9CA76ED395');
        $this->addSql('ALTER TABLE `spending_limit` DROP FOREIGN KEY FK_A8C2C3B312469DE2');
        $this->addSql('ALTER TABLE `spending_limit` DROP FOREIGN KEY FK_A8C2C3B3A76ED395');
        $this->addSql('ALTER TABLE `auditoria` DROP FOREIGN KEY FK_AF4BB49DA76ED395');
        $this->addSql('ALTER TABLE `movimiento` DROP FOREIGN KEY FK_C8FF107A12469DE2');
        $this->addSql('ALTER TABLE `movimiento` DROP FOREIGN KEY FK_C8FF107A9B6B5FBA');
        $this->addSql('ALTER TABLE `movimiento` DROP FOREIGN KEY FK_C8FF107AA76ED395');
        $this->addSql('ALTER TABLE `persona` DROP FOREIGN KEY FK_51E5B69BA76ED395');

        // 2. Tablas.
        $this->addSql('RENAME TABLE `user` TO usuario, `account` TO cuenta, `category` TO categoria, `shortcut` TO atajo, `notification` TO notificacion, `spending_limit` TO limite_gasto, `savings_goal` TO objetivo_ahorro');

        // 3. Columnas.
        $this->addSql('ALTER TABLE usuario CHANGE `email` `correo_electronico` VARCHAR(180) NOT NULL, CHANGE `password` `contrasena` VARCHAR(255) NOT NULL, CHANGE `username` `nombre_usuario` VARCHAR(180) NOT NULL, CHANGE `is_active` `activo` TINYINT DEFAULT 1 NOT NULL, CHANGE `theme_config` `configuracion_tema` JSON DEFAULT NULL, CHANGE `created_at` `fecha_creacion` DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL');
        $this->addSql('ALTER TABLE cuenta CHANGE `user_id` `usuario_id` INT NOT NULL');
        $this->addSql('ALTER TABLE categoria CHANGE `user_id` `usuario_id` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE atajo CHANGE `created_at` `fecha_creacion` DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL, CHANGE `user_id` `usuario_id` INT NOT NULL, CHANGE `account_id` `cuenta_id` INT NOT NULL, CHANGE `category_id` `categoria_id` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE notificacion CHANGE `created_at` `fecha_creacion` DATETIME NOT NULL, CHANGE `user_id` `usuario_id` INT NOT NULL');
        $this->addSql('ALTER TABLE objetivo_ahorro CHANGE `created_at` `fecha_creacion` DATETIME NOT NULL, CHANGE `user_id` `usuario_id` INT NOT NULL, CHANGE `account_id` `cuenta_id` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE limite_gasto CHANGE `created_at` `fecha_creacion` DATETIME NOT NULL, CHANGE `user_id` `usuario_id` INT NOT NULL, CHANGE `category_id` `categoria_id` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE auditoria CHANGE `ip_address` `direccion_ip` VARCHAR(45) DEFAULT NULL, CHANGE `user_agent` `agente_usuario` LONGTEXT DEFAULT NULL, CHANGE `user_id` `usuario_id` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE movimiento CHANGE `user_id` `usuario_id` INT NOT NULL, CHANGE `account_id` `cuenta_id` INT NOT NULL, CHANGE `uuid_offline` `uuid_sin_conexion` VARCHAR(36) NOT NULL, CHANGE `category_id` `categoria_id` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE persona CHANGE `user_id` `usuario_id` INT NOT NULL');

        // 4. Índices.
        $this->addSql('ALTER TABLE usuario RENAME INDEX UNIQ_IDENTIFIER_EMAIL TO UNIQ_USUARIO_CORREO');
        $this->addSql('ALTER TABLE usuario RENAME INDEX UNIQ_IDENTIFIER_USERNAME TO UNIQ_USUARIO_NOMBRE');
        $this->addSql('ALTER TABLE cuenta RENAME INDEX IDX_7D3656A4A76ED395 TO IDX_31C7BFCFDB38439E');
        $this->addSql('ALTER TABLE categoria RENAME INDEX IDX_64C19C1A76ED395 TO IDX_4E10122DDB38439E');
        $this->addSql('ALTER TABLE notificacion RENAME INDEX IDX_BF5476CAA76ED395 TO IDX_729A19ECDB38439E');
        $this->addSql('ALTER TABLE objetivo_ahorro RENAME INDEX IDX_D3D1CD16A76ED395 TO IDX_8AB32A05DB38439E');
        $this->addSql('ALTER TABLE objetivo_ahorro RENAME INDEX IDX_D3D1CD169B6B5FBA TO IDX_8AB32A059AEFF118');
        $this->addSql('ALTER TABLE atajo RENAME INDEX IDX_2EF83F9CA76ED395 TO IDX_8D27C0D8DB38439E');
        $this->addSql('ALTER TABLE atajo RENAME INDEX IDX_2EF83F9C9B6B5FBA TO IDX_8D27C0D89AEFF118');
        $this->addSql('ALTER TABLE atajo RENAME INDEX IDX_2EF83F9C12469DE2 TO IDX_8D27C0D83397707A');
        $this->addSql('ALTER TABLE limite_gasto RENAME INDEX IDX_A8C2C3B3A76ED395 TO IDX_CDE09C67DB38439E');
        $this->addSql('ALTER TABLE limite_gasto RENAME INDEX IDX_A8C2C3B312469DE2 TO IDX_CDE09C673397707A');
        $this->addSql('ALTER TABLE auditoria RENAME INDEX IDX_AF4BB49DA76ED395 TO IDX_AF4BB49DDB38439E');
        $this->addSql('ALTER TABLE movimiento RENAME INDEX IDX_C8FF107AA76ED395 TO IDX_C8FF107ADB38439E');
        $this->addSql('ALTER TABLE movimiento RENAME INDEX IDX_C8FF107A9B6B5FBA TO IDX_C8FF107A9AEFF118');
        $this->addSql('ALTER TABLE movimiento RENAME INDEX IDX_C8FF107A12469DE2 TO IDX_C8FF107A3397707A');
        $this->addSql('ALTER TABLE movimiento RENAME INDEX UNIQ_C8FF107AAD43E90E TO UNIQ_C8FF107A88D102C2');
        $this->addSql('ALTER TABLE persona RENAME INDEX UNIQ_51E5B69BA76ED395 TO UNIQ_51E5B69BDB38439E');

        // 5. FK con los nombres que Doctrine espera para el esquema traducido.
        $this->addSql('ALTER TABLE cuenta ADD CONSTRAINT FK_31C7BFCFDB38439E FOREIGN KEY (usuario_id) REFERENCES usuario (id)');
        $this->addSql('ALTER TABLE categoria ADD CONSTRAINT FK_4E10122DDB38439E FOREIGN KEY (usuario_id) REFERENCES usuario (id)');
        $this->addSql('ALTER TABLE notificacion ADD CONSTRAINT FK_729A19ECDB38439E FOREIGN KEY (usuario_id) REFERENCES usuario (id)');
        $this->addSql('ALTER TABLE objetivo_ahorro ADD CONSTRAINT FK_8AB32A05DB38439E FOREIGN KEY (usuario_id) REFERENCES usuario (id)');
        $this->addSql('ALTER TABLE objetivo_ahorro ADD CONSTRAINT FK_8AB32A059AEFF118 FOREIGN KEY (cuenta_id) REFERENCES cuenta (id)');
        $this->addSql('ALTER TABLE atajo ADD CONSTRAINT FK_8D27C0D8DB38439E FOREIGN KEY (usuario_id) REFERENCES usuario (id)');
        $this->addSql('ALTER TABLE atajo ADD CONSTRAINT FK_8D27C0D89AEFF118 FOREIGN KEY (cuenta_id) REFERENCES cuenta (id)');
        $this->addSql('ALTER TABLE atajo ADD CONSTRAINT FK_8D27C0D83397707A FOREIGN KEY (categoria_id) REFERENCES categoria (id)');
        $this->addSql('ALTER TABLE limite_gasto ADD CONSTRAINT FK_CDE09C67DB38439E FOREIGN KEY (usuario_id) REFERENCES usuario (id)');
        $this->addSql('ALTER TABLE limite_gasto ADD CONSTRAINT FK_CDE09C673397707A FOREIGN KEY (categoria_id) REFERENCES categoria (id)');
        $this->addSql('ALTER TABLE auditoria ADD CONSTRAINT FK_AF4BB49DDB38439E FOREIGN KEY (usuario_id) REFERENCES usuario (id)');
        $this->addSql('ALTER TABLE movimiento ADD CONSTRAINT FK_C8FF107ADB38439E FOREIGN KEY (usuario_id) REFERENCES usuario (id)');
        $this->addSql('ALTER TABLE movimiento ADD CONSTRAINT FK_C8FF107A9AEFF118 FOREIGN KEY (cuenta_id) REFERENCES cuenta (id)');
        $this->addSql('ALTER TABLE movimiento ADD CONSTRAINT FK_C8FF107A3397707A FOREIGN KEY (categoria_id) REFERENCES categoria (id)');
        $this->addSql('ALTER TABLE persona ADD CONSTRAINT FK_51E5B69BDB38439E FOREIGN KEY (usuario_id) REFERENCES usuario (id)');
    }

    public function down(Schema $schema): void
    {
        // 1. FK.
        $this->addSql('ALTER TABLE cuenta DROP FOREIGN KEY FK_31C7BFCFDB38439E');
        $this->addSql('ALTER TABLE categoria DROP FOREIGN KEY FK_4E10122DDB38439E');
        $this->addSql('ALTER TABLE notificacion DROP FOREIGN KEY FK_729A19ECDB38439E');
        $this->addSql('ALTER TABLE objetivo_ahorro DROP FOREIGN KEY FK_8AB32A05DB38439E');
        $this->addSql('ALTER TABLE objetivo_ahorro DROP FOREIGN KEY FK_8AB32A059AEFF118');
        $this->addSql('ALTER TABLE atajo DROP FOREIGN KEY FK_8D27C0D8DB38439E');
        $this->addSql('ALTER TABLE atajo DROP FOREIGN KEY FK_8D27C0D89AEFF118');
        $this->addSql('ALTER TABLE atajo DROP FOREIGN KEY FK_8D27C0D83397707A');
        $this->addSql('ALTER TABLE limite_gasto DROP FOREIGN KEY FK_CDE09C67DB38439E');
        $this->addSql('ALTER TABLE limite_gasto DROP FOREIGN KEY FK_CDE09C673397707A');
        $this->addSql('ALTER TABLE auditoria DROP FOREIGN KEY FK_AF4BB49DDB38439E');
        $this->addSql('ALTER TABLE movimiento DROP FOREIGN KEY FK_C8FF107ADB38439E');
        $this->addSql('ALTER TABLE movimiento DROP FOREIGN KEY FK_C8FF107A9AEFF118');
        $this->addSql('ALTER TABLE movimiento DROP FOREIGN KEY FK_C8FF107A3397707A');
        $this->addSql('ALTER TABLE persona DROP FOREIGN KEY FK_51E5B69BDB38439E');

        // 2. Índices.
        $this->addSql('ALTER TABLE usuario RENAME INDEX UNIQ_USUARIO_CORREO TO UNIQ_IDENTIFIER_EMAIL');
        $this->addSql('ALTER TABLE usuario RENAME INDEX UNIQ_USUARIO_NOMBRE TO UNIQ_IDENTIFIER_USERNAME');
        $this->addSql('ALTER TABLE cuenta RENAME INDEX IDX_31C7BFCFDB38439E TO IDX_7D3656A4A76ED395');
        $this->addSql('ALTER TABLE categoria RENAME INDEX IDX_4E10122DDB38439E TO IDX_64C19C1A76ED395');
        $this->addSql('ALTER TABLE notificacion RENAME INDEX IDX_729A19ECDB38439E TO IDX_BF5476CAA76ED395');
        $this->addSql('ALTER TABLE objetivo_ahorro RENAME INDEX IDX_8AB32A05DB38439E TO IDX_D3D1CD16A76ED395');
        $this->addSql('ALTER TABLE objetivo_ahorro RENAME INDEX IDX_8AB32A059AEFF118 TO IDX_D3D1CD169B6B5FBA');
        $this->addSql('ALTER TABLE atajo RENAME INDEX IDX_8D27C0D8DB38439E TO IDX_2EF83F9CA76ED395');
        $this->addSql('ALTER TABLE atajo RENAME INDEX IDX_8D27C0D89AEFF118 TO IDX_2EF83F9C9B6B5FBA');
        $this->addSql('ALTER TABLE atajo RENAME INDEX IDX_8D27C0D83397707A TO IDX_2EF83F9C12469DE2');
        $this->addSql('ALTER TABLE limite_gasto RENAME INDEX IDX_CDE09C67DB38439E TO IDX_A8C2C3B3A76ED395');
        $this->addSql('ALTER TABLE limite_gasto RENAME INDEX IDX_CDE09C673397707A TO IDX_A8C2C3B312469DE2');
        $this->addSql('ALTER TABLE auditoria RENAME INDEX IDX_AF4BB49DDB38439E TO IDX_AF4BB49DA76ED395');
        $this->addSql('ALTER TABLE movimiento RENAME INDEX IDX_C8FF107ADB38439E TO IDX_C8FF107AA76ED395');
        $this->addSql('ALTER TABLE movimiento RENAME INDEX IDX_C8FF107A9AEFF118 TO IDX_C8FF107A9B6B5FBA');
        $this->addSql('ALTER TABLE movimiento RENAME INDEX IDX_C8FF107A3397707A TO IDX_C8FF107A12469DE2');
        $this->addSql('ALTER TABLE movimiento RENAME INDEX UNIQ_C8FF107A88D102C2 TO UNIQ_C8FF107AAD43E90E');
        $this->addSql('ALTER TABLE persona RENAME INDEX UNIQ_51E5B69BDB38439E TO UNIQ_51E5B69BA76ED395');

        // 3. Columnas.
        $this->addSql('ALTER TABLE usuario CHANGE `correo_electronico` `email` VARCHAR(180) NOT NULL, CHANGE `contrasena` `password` VARCHAR(255) NOT NULL, CHANGE `nombre_usuario` `username` VARCHAR(180) NOT NULL, CHANGE `activo` `is_active` TINYINT DEFAULT 1 NOT NULL, CHANGE `configuracion_tema` `theme_config` JSON DEFAULT NULL, CHANGE `fecha_creacion` `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL');
        $this->addSql('ALTER TABLE cuenta CHANGE `usuario_id` `user_id` INT NOT NULL');
        $this->addSql('ALTER TABLE categoria CHANGE `usuario_id` `user_id` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE atajo CHANGE `fecha_creacion` `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL, CHANGE `usuario_id` `user_id` INT NOT NULL, CHANGE `cuenta_id` `account_id` INT NOT NULL, CHANGE `categoria_id` `category_id` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE notificacion CHANGE `fecha_creacion` `created_at` DATETIME NOT NULL, CHANGE `usuario_id` `user_id` INT NOT NULL');
        $this->addSql('ALTER TABLE objetivo_ahorro CHANGE `fecha_creacion` `created_at` DATETIME NOT NULL, CHANGE `usuario_id` `user_id` INT NOT NULL, CHANGE `cuenta_id` `account_id` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE limite_gasto CHANGE `fecha_creacion` `created_at` DATETIME NOT NULL, CHANGE `usuario_id` `user_id` INT NOT NULL, CHANGE `categoria_id` `category_id` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE auditoria CHANGE `direccion_ip` `ip_address` VARCHAR(45) DEFAULT NULL, CHANGE `agente_usuario` `user_agent` LONGTEXT DEFAULT NULL, CHANGE `usuario_id` `user_id` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE movimiento CHANGE `usuario_id` `user_id` INT NOT NULL, CHANGE `cuenta_id` `account_id` INT NOT NULL, CHANGE `uuid_sin_conexion` `uuid_offline` VARCHAR(36) NOT NULL, CHANGE `categoria_id` `category_id` INT DEFAULT NULL');
        $this->addSql('ALTER TABLE persona CHANGE `usuario_id` `user_id` INT NOT NULL');

        // 4. Tablas.
        $this->addSql('RENAME TABLE usuario TO `user`, cuenta TO `account`, categoria TO `category`, atajo TO `shortcut`, notificacion TO `notification`, limite_gasto TO `spending_limit`, objetivo_ahorro TO `savings_goal`');

        // 5. FK originales.
        $this->addSql('ALTER TABLE `account` ADD CONSTRAINT FK_7D3656A4A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE `category` ADD CONSTRAINT FK_64C19C1A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE `notification` ADD CONSTRAINT FK_BF5476CAA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE `savings_goal` ADD CONSTRAINT FK_D3D1CD169B6B5FBA FOREIGN KEY (account_id) REFERENCES `account` (id)');
        $this->addSql('ALTER TABLE `savings_goal` ADD CONSTRAINT FK_D3D1CD16A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE `shortcut` ADD CONSTRAINT FK_2EF83F9C12469DE2 FOREIGN KEY (category_id) REFERENCES `category` (id)');
        $this->addSql('ALTER TABLE `shortcut` ADD CONSTRAINT FK_2EF83F9C9B6B5FBA FOREIGN KEY (account_id) REFERENCES `account` (id)');
        $this->addSql('ALTER TABLE `shortcut` ADD CONSTRAINT FK_2EF83F9CA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE `spending_limit` ADD CONSTRAINT FK_A8C2C3B312469DE2 FOREIGN KEY (category_id) REFERENCES `category` (id)');
        $this->addSql('ALTER TABLE `spending_limit` ADD CONSTRAINT FK_A8C2C3B3A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE `auditoria` ADD CONSTRAINT FK_AF4BB49DA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE `movimiento` ADD CONSTRAINT FK_C8FF107A12469DE2 FOREIGN KEY (category_id) REFERENCES `category` (id)');
        $this->addSql('ALTER TABLE `movimiento` ADD CONSTRAINT FK_C8FF107A9B6B5FBA FOREIGN KEY (account_id) REFERENCES `account` (id)');
        $this->addSql('ALTER TABLE `movimiento` ADD CONSTRAINT FK_C8FF107AA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE `persona` ADD CONSTRAINT FK_51E5B69BA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
    }
}
