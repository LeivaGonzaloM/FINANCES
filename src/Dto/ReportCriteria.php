<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Criterios del constructor de reportes exportables.
 */
final class ReportCriteria
{
    #[Assert\Choice(choices: ['transacciones', 'cuentas', 'categorias', 'atajos'], message: 'Selecciona una tabla válida.')]
    public string $table = 'transacciones';

    #[Assert\Choice(choices: ['xlsx', 'csv', 'pdf'], message: 'Selecciona un formato válido.')]
    public string $format = 'xlsx';

    /** @var list<string> */
    public array $fields = ['fecha', 'tipo', 'descripcion', 'monto', 'cuenta', 'categoria'];

    public ?\DateTimeInterface $from = null;

    public ?\DateTimeInterface $to = null;

    /**
     * @return array<string, array<string, string>>
     */
    public static function fieldCatalog(): array
    {
        return [
            'transacciones' => [
                'fecha' => 'Fecha',
                'tipo' => 'Tipo',
                'descripcion' => 'Descripción',
                'monto' => 'Monto',
                'cuenta' => 'Cuenta',
                'categoria' => 'Categoría',
                'uuid' => 'UUID offline',
            ],
            'cuentas' => [
                'nombre' => 'Nombre',
                'tipo' => 'Tipo',
                'moneda' => 'Moneda',
                'saldoInicial' => 'Saldo inicial',
                'saldoActual' => 'Saldo actual',
                'movimientos' => 'Cantidad de movimientos',
            ],
            'categorias' => [
                'nombre' => 'Nombre',
                'tipo' => 'Tipo',
                'color' => 'Color',
                'icono' => 'Ícono',
                'movimientos' => 'Cantidad de movimientos',
            ],
            'atajos' => [
                'nombre' => 'Nombre',
                'icono' => 'Ícono',
                'tipo' => 'Tipo',
                'monto' => 'Monto',
                'cuenta' => 'Cuenta',
                'categoria' => 'Categoría',
                'descripcion' => 'Descripción',
                'creado' => 'Creado',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function allowedFields(): array
    {
        return self::fieldCatalog()[$this->table] ?? [];
    }

    public function allowedTableName(): string
    {
        return match ($this->table) {
            'cuentas' => 'Cuentas y billeteras',
            'categorias' => 'Categorías',
            'atajos' => 'Atajos',
            default => 'Movimientos',
        };
    }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        $allowed = $this->allowedFields();

        if ([] === $this->fields) {
            $context->buildViolation('Selecciona al menos un campo.')
                ->atPath('fields')
                ->addViolation();
        }

        $invalid = array_diff($this->fields, array_keys($allowed));
        if ([] !== $invalid) {
            $context->buildViolation('Hay campos que no pertenecen a la tabla elegida.')
                ->atPath('fields')
                ->addViolation();
        }

        if (null !== $this->from && null !== $this->to && $this->from > $this->to) {
            $context->buildViolation('La fecha desde debe ser anterior a la fecha hasta.')
                ->atPath('from')
                ->addViolation();
        }
    }
}
