<?php

namespace App\Validator;

use App\Repository\CurrencyRepository;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

#[AutoconfigureTag('validator.constraint_validator')]
final class CurrencyCodeValidator extends ConstraintValidator
{
    public function __construct(private CurrencyRepository $currencies)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof CurrencyCode || null === $value || '' === trim((string) $value)) {
            return;
        }

        // En instalaciones aún no sembradas se permite cualquier código con
        // forma válida para no dejar la app inutilizable antes de la migración.
        if (0 === $this->currencies->countActive()) {
            return;
        }

        if (!$this->currencies->existsActiveCode((string) $value)) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ value }}', (string) $value)
                ->addViolation();
        }
    }
}
