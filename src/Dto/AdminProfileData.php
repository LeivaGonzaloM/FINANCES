<?php

namespace App\Dto;

use App\Entity\Persona;
use App\Entity\User;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Datos editables por el propio administrador. No incluye roles ni estado:
 * esos atributos se gestionan desde el CRUD de usuarios, no desde el perfil.
 */
final class AdminProfileData
{
    #[Assert\NotBlank(message: 'Indicá el correo electrónico.')]
    #[Assert\Email(message: 'El correo electrónico no es válido.')]
    #[Assert\Length(max: 180)]
    public string $email = '';

    #[Assert\NotBlank(message: 'Indicá el nombre de usuario.')]
    #[Assert\Length(min: 3, max: 180)]
    public string $username = '';

    #[Assert\Length(min: 8, max: 128, minMessage: 'La contraseña debe tener al menos 8 caracteres.')]
    public ?string $newPassword = null;

    public ?string $repeatPassword = null;

    #[Assert\NotBlank(message: 'Indicá el nombre.')]
    #[Assert\Length(max: 100)]
    public string $nombre = '';

    #[Assert\NotBlank(message: 'Indicá el apellido.')]
    #[Assert\Length(max: 100)]
    public string $apellido = '';

    #[Assert\NotBlank(message: 'Indicá el DNI.')]
    #[Assert\Length(max: 50)]
    public string $dni = '';

    #[Assert\Length(max: 50)]
    public ?string $telefono = null;

    #[Assert\NotBlank(message: 'Indicá la dirección.')]
    #[Assert\Length(max: 50)]
    public string $direccion = '';

    #[Assert\Choice(choices: ['personal', 'empresarial'], message: 'El tipo de perfil debe ser personal o empresarial.')]
    public string $tipoPerfil = 'personal';

    #[Assert\When(
        expression: 'this.tipoPerfil === "empresarial"',
        constraints: new Assert\NotBlank(message: 'La razón social es obligatoria para perfiles empresariales.'),
    )]
    #[Assert\Length(max: 255)]
    public ?string $razonSocial = null;

    #[Assert\Regex(
        pattern: '~^(?:https?://\S+|data:image/\S+|/\S*|[A-Za-z0-9._-]+\.(?:jpe?g|png|webp|gif))$~i',
        message: 'Indicá una URL válida o subí una imagen desde el dispositivo.',
    )]
    #[Assert\Length(max: 255)]
    public ?string $fotoPerfil = null;

    #[Assert\Image(
        maxSize: '2M',
        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
        maxSizeMessage: 'La imagen no debe superar los 2 MB.',
        mimeTypesMessage: 'Usá una imagen JPEG, PNG o WebP.',
    )]
    public ?UploadedFile $fotoPerfilArchivo = null;

    #[Assert\Callback]
    public function validatePasswords(ExecutionContextInterface $context): void
    {
        if (null !== $this->newPassword && '' !== $this->newPassword && $this->newPassword !== $this->repeatPassword) {
            $context->buildViolation('Las contraseñas no coinciden.')
                ->atPath('repeatPassword')
                ->addViolation();
        }
    }

    public static function from(User $user, Persona $persona): self
    {
        $data = new self();
        $data->email = $user->getEmail() ?? '';
        $data->username = $user->getUsername() ?? '';
        $data->nombre = $persona->getNombre() ?? '';
        $data->apellido = $persona->getApellido() ?? '';
        $data->dni = $persona->getDni() ?? '';
        $data->telefono = $persona->getTelefono();
        $data->direccion = $persona->getDireccion() ?? '';
        $data->tipoPerfil = $persona->getTipoPerfil() ?? 'personal';
        $data->razonSocial = $persona->getRazonSocial();
        $data->fotoPerfil = $persona->getFotoPerfil();

        return $data;
    }
}
