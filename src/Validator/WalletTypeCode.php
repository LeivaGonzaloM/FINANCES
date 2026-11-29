<?php

namespace App\Validator;

use App\Validator\WalletTypeCodeValidator;
use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
final class WalletTypeCode extends Constraint
{
    public string $message = 'El tipo de billetera "{{ value }}" no está habilitado en el catálogo.';

    public function validatedBy(): string
    {
        return WalletTypeCodeValidator::class;
    }
}
