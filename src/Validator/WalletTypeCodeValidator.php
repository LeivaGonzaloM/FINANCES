<?php

namespace App\Validator;

use App\Repository\WalletTypeRepository;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

#[AutoconfigureTag('validator.constraint_validator')]
final class WalletTypeCodeValidator extends ConstraintValidator
{
    public function __construct(private WalletTypeRepository $walletTypes)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof WalletTypeCode || null === $value || '' === trim((string) $value)) {
            return;
        }

        if (0 === $this->walletTypes->countActive()) {
            return;
        }

        if (!$this->walletTypes->existsActiveCode((string) $value)) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ value }}', (string) $value)
                ->addViolation();
        }
    }
}
