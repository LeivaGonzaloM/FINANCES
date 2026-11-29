<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Filtros de la pantalla de movimientos. Se enlaza con #[MapQueryString].
 */
final readonly class TransactionFilter
{
    public function __construct(
        public ?int $account = null,
        public ?int $category = null,
        #[Assert\Choice(choices: ['gasto', 'ingreso', 'transferencia'], message: 'Selecciona un tipo válido.')]
        public ?string $tipo = null,
        #[Assert\Regex(pattern: '/^\d{4}-\d{2}-\d{2}$/', message: 'Usá el formato AAAA-MM-DD.')]
        #[Assert\Date(message: 'La fecha desde no es válida.')]
        public ?string $desde = null,
        #[Assert\Regex(pattern: '/^\d{4}-\d{2}-\d{2}$/', message: 'Usá el formato AAAA-MM-DD.')]
        #[Assert\Date(message: 'La fecha hasta no es válida.')]
        public ?string $hasta = null,
        #[Assert\Length(max: 100)]
        public ?string $q = null,
    ) {
    }

    public function hasAny(): bool
    {
        return null !== $this->account
            || null !== $this->category
            || null !== $this->tipo
            || null !== $this->desde
            || null !== $this->hasta
            || (null !== $this->q && '' !== $this->q);
    }

    public function getFechaDesde(): ?\DateTime
    {
        return self::parseDate($this->desde);
    }

    public function getFechaHastaExclusive(): ?\DateTime
    {
        $date = self::parseDate($this->hasta);

        return $date?->modify('+1 day');
    }

    #[Assert\Callback]
    public function validateDateRange(\Symfony\Component\Validator\Context\ExecutionContextInterface $context): void
    {
        $from = $this->getFechaDesde();
        $to = $this->getFechaHastaExclusive();

        if (null !== $from && null !== $to && $from >= $to) {
            $context->buildViolation('La fecha desde debe ser anterior a la fecha hasta.')
                ->atPath('desde')
                ->addViolation();
        }
    }

    private static function parseDate(?string $value): ?\DateTime
    {
        if (null === $value || '' === $value) {
            return null;
        }

        $date = \DateTime::createFromFormat('!Y-m-d', $value);

        return false === $date ? null : $date;
    }
}
