<?php

namespace App\Service;

use App\Entity\Category;
use App\Entity\Currency;
use App\Entity\WalletType;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Datos base y categorías de ejemplo compartidos por el comando de siembra y
 * por la base de tests. La migración SQL inserta el mismo conjunto inicial.
 */
final readonly class CatalogSeeder
{
    private const CURRENCIES = [
        ['codigo' => 'ARS', 'nombre' => 'Peso argentino', 'simbolo' => '$', 'decimales' => 2],
        ['codigo' => 'USD', 'nombre' => 'Dólar estadounidense', 'simbolo' => 'US$', 'decimales' => 2],
        ['codigo' => 'EUR', 'nombre' => 'Euro', 'simbolo' => '€', 'decimales' => 2],
    ];

    private const WALLET_TYPES = [
        ['codigo' => 'efectivo', 'nombre' => 'Efectivo', 'descripcion' => 'Billetes y monedas físicas', 'icono' => 'bi-cash'],
        ['codigo' => 'banco', 'nombre' => 'Cuenta bancaria', 'descripcion' => 'Cuenta corriente o de ahorro', 'icono' => 'bi-bank'],
        ['codigo' => 'billetera', 'nombre' => 'Billetera virtual', 'descripcion' => 'Mercado Pago, PayPal y similares', 'icono' => 'bi-wallet2'],
        ['codigo' => 'cripto', 'nombre' => 'Criptomonedas', 'descripcion' => 'Billeteras de activos digitales', 'icono' => 'bi-currency-bitcoin'],
    ];

    private const CATEGORIES = [
        ['nombre' => 'Alimentos', 'tipo' => 'gasto', 'color' => '#eab308', 'icono' => 'bi-cart3'],
        ['nombre' => 'Transporte', 'tipo' => 'gasto', 'color' => '#38bdf8', 'icono' => 'bi-bus-front'],
        ['nombre' => 'Vivienda', 'tipo' => 'gasto', 'color' => '#a78bfa', 'icono' => 'bi-house-door'],
        ['nombre' => 'Servicios', 'tipo' => 'gasto', 'color' => '#22d3ee', 'icono' => 'bi-lightning-charge'],
        ['nombre' => 'Salud', 'tipo' => 'gasto', 'color' => '#f472b6', 'icono' => 'bi-heart-pulse'],
        ['nombre' => 'Entretenimiento', 'tipo' => 'gasto', 'color' => '#fb923c', 'icono' => 'bi-controller'],
        ['nombre' => 'Compras', 'tipo' => 'gasto', 'color' => '#f87171', 'icono' => 'bi-bag'],
        ['nombre' => 'Educación', 'tipo' => 'gasto', 'color' => '#818cf8', 'icono' => 'bi-mortarboard'],
        ['nombre' => 'Suscripciones', 'tipo' => 'gasto', 'color' => '#c084fc', 'icono' => 'bi-repeat'],
        ['nombre' => 'Impuestos', 'tipo' => 'gasto', 'color' => '#94a3b8', 'icono' => 'bi-receipt'],
        ['nombre' => 'Nómina', 'tipo' => 'ingreso', 'color' => '#10b981', 'icono' => 'bi-cash-coin'],
        ['nombre' => 'Ventas', 'tipo' => 'ingreso', 'color' => '#34d399', 'icono' => 'bi-graph-up-arrow'],
        ['nombre' => 'Freelance', 'tipo' => 'ingreso', 'color' => '#2dd4bf', 'icono' => 'bi-laptop'],
        ['nombre' => 'Inversiones', 'tipo' => 'ingreso', 'color' => '#a3e635', 'icono' => 'bi-piggy-bank'],
        ['nombre' => 'Reembolsos', 'tipo' => 'ingreso', 'color' => '#67e8f9', 'icono' => 'bi-arrow-return-left'],
        ['nombre' => 'Otros ingresos', 'tipo' => 'ingreso', 'color' => '#4ade80', 'icono' => 'bi-plus-circle'],
    ];

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * Inserta sólamente lo que falta; puede ejecutarse las veces que haga falta.
     */
    public function seed(): void
    {
        $this->seedCurrencies();
        $this->seedWalletTypes();
        $this->seedCategories();
        $this->entityManager->flush();
    }

    private function seedCurrencies(): void
    {
        $repository = $this->entityManager->getRepository(Currency::class);
        foreach (self::CURRENCIES as $data) {
            $currency = $repository->findOneBy(['codigo' => $data['codigo']]);
            if (null === $currency) {
                $currency = new Currency();
                $currency->setCodigo($data['codigo']);
                $this->entityManager->persist($currency);
            }
            $currency->setNombre($data['nombre'])
                ->setSimbolo($data['simbolo'])
                ->setDecimales($data['decimales'])
                ->setActivo(true);
        }
    }

    private function seedWalletTypes(): void
    {
        $repository = $this->entityManager->getRepository(WalletType::class);
        foreach (self::WALLET_TYPES as $data) {
            $walletType = $repository->findOneBy(['codigo' => $data['codigo']]);
            if (null === $walletType) {
                $walletType = new WalletType();
                $walletType->setCodigo($data['codigo']);
                $this->entityManager->persist($walletType);
            }
            $walletType->setNombre($data['nombre'])
                ->setDescripcion($data['descripcion'])
                ->setIcono($data['icono'])
                ->setActivo(true);
        }
    }

    private function seedCategories(): void
    {
        $repository = $this->entityManager->getRepository(Category::class);
        foreach (self::CATEGORIES as $data) {
            $category = $repository->findOneBy([
                'nombre' => $data['nombre'],
                'tipo' => $data['tipo'],
                'user' => null,
            ]);
            if (null !== $category) {
                continue;
            }
            $category = new Category();
            $category->setNombre($data['nombre'])
                ->setTipo($data['tipo'])
                ->setColorHex($data['color'])
                ->setIcono($data['icono'])
                ->setUser(null);
            $this->entityManager->persist($category);
        }
    }
}
