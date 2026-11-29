<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Catálogos administrables de monedas y tipos de billetera, más categorías
 * globales de ejemplo para poblar el MVP sin depender de datos de usuario.
 */
final class Version20261120030000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Crea moneda y tipo_billetera y siembra categorías globales de ejemplo';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE moneda (id INT AUTO_INCREMENT NOT NULL, codigo VARCHAR(10) NOT NULL, nombre VARCHAR(80) NOT NULL, simbolo VARCHAR(10) DEFAULT NULL, decimales INT DEFAULT 2 NOT NULL, activo TINYINT(1) DEFAULT 1 NOT NULL, UNIQUE INDEX UNIQ_MONEDA_CODIGO (codigo), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tipo_billetera (id INT AUTO_INCREMENT NOT NULL, codigo VARCHAR(40) NOT NULL, nombre VARCHAR(100) NOT NULL, descripcion VARCHAR(255) DEFAULT NULL, icono VARCHAR(50) DEFAULT NULL, activo TINYINT(1) DEFAULT 1 NOT NULL, UNIQUE INDEX UNIQ_TIPO_BILLETERA_CODIGO (codigo), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4');

        $this->addSql("INSERT INTO moneda (codigo, nombre, simbolo, decimales, activo) VALUES ('ARS', 'Peso argentino', '$', 2, 1), ('USD', 'Dólar estadounidense', 'US$', 2, 1), ('EUR', 'Euro', '€', 2, 1)");
        $this->addSql("INSERT INTO tipo_billetera (codigo, nombre, descripcion, icono, activo) VALUES ('efectivo', 'Efectivo', 'Billetes y monedas físicas', 'bi-cash', 1), ('banco', 'Cuenta bancaria', 'Cuenta corriente o de ahorro', 'bi-bank', 1), ('billetera', 'Billetera virtual', 'Mercado Pago, PayPal y similares', 'bi-wallet2', 1), ('cripto', 'Criptomonedas', 'Billeteras de activos digitales', 'bi-currency-bitcoin', 1)");

        $categorias = [
            ['Alimentos', 'gasto', '#eab308', 'bi-cart3'],
            ['Transporte', 'gasto', '#38bdf8', 'bi-bus-front'],
            ['Vivienda', 'gasto', '#a78bfa', 'bi-house-door'],
            ['Servicios', 'gasto', '#22d3ee', 'bi-lightning-charge'],
            ['Salud', 'gasto', '#f472b6', 'bi-heart-pulse'],
            ['Entretenimiento', 'gasto', '#fb923c', 'bi-controller'],
            ['Compras', 'gasto', '#f87171', 'bi-bag'],
            ['Educación', 'gasto', '#818cf8', 'bi-mortarboard'],
            ['Suscripciones', 'gasto', '#c084fc', 'bi-repeat'],
            ['Impuestos', 'gasto', '#94a3b8', 'bi-receipt'],
            ['Nómina', 'ingreso', '#10b981', 'bi-cash-coin'],
            ['Ventas', 'ingreso', '#34d399', 'bi-graph-up-arrow'],
            ['Freelance', 'ingreso', '#2dd4bf', 'bi-laptop'],
            ['Inversiones', 'ingreso', '#a3e635', 'bi-piggy-bank'],
            ['Reembolsos', 'ingreso', '#67e8f9', 'bi-arrow-return-left'],
            ['Otros ingresos', 'ingreso', '#4ade80', 'bi-plus-circle'],
        ];

        foreach ($categorias as [$nombre, $tipo, $color, $icono]) {
            $this->addSql(\sprintf(
                "INSERT INTO categoria (nombre, tipo, color_hex, icono, usuario_id) VALUES ('%s', '%s', '%s', '%s', NULL)",
                addslashes($nombre),
                $tipo,
                $color,
                $icono,
            ));
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM categoria WHERE usuario_id IS NULL AND nombre IN ('Alimentos', 'Transporte', 'Vivienda', 'Servicios', 'Salud', 'Entretenimiento', 'Compras', 'Educación', 'Suscripciones', 'Impuestos', 'Nómina', 'Ventas', 'Freelance', 'Inversiones', 'Reembolsos', 'Otros ingresos')");
        $this->addSql('DROP TABLE tipo_billetera');
        $this->addSql('DROP TABLE moneda');
    }
}
