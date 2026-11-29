<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Modelo del formulario público de contacto. No es readonly porque Symfony Form
 * necesita poder escribir sus propiedades al hacer bind del request.
 */
final class ContactMessage
{
    #[Assert\NotBlank(message: 'Decinos tu nombre.')]
    #[Assert\Length(max: 120)]
    public string $nombre = '';

    #[Assert\NotBlank(message: 'Dejanos tu correo para responderte.')]
    #[Assert\Email(message: 'El correo electrónico no es válido.')]
    #[Assert\Length(max: 180)]
    public string $email = '';

    #[Assert\Length(max: 180)]
    public string $asunto = 'Consulta general';

    #[Assert\NotBlank(message: 'Escribí el mensaje.')]
    #[Assert\Length(min: 10, max: 4000, minMessage: 'El mensaje es demasiado corto.')]
    public string $mensaje = '';
}
