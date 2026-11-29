<?php

namespace App\Validator;

use App\Validator\CurrencyCodeValidator;
use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
final class CurrencyCode extends Constraint
{
    public string $message = 'La moneda "{{ value }}" no está habilitada en el catálogo.';

    public function validatedBy(): string
    {
        return CurrencyCodeValidator::class;
    }
}
