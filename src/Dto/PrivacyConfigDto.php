<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class PrivacyConfigDto
{
    public function __construct(
        #[Assert\Type(type: 'bool', message: 'El valor de privacidad debe ser verdadero o falso.')]
        public bool $ocultar = false,
    ) {
    }
}
