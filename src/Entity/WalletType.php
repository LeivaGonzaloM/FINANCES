<?php

namespace App\Entity;

use App\Repository\WalletTypeRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Catálogo administrable de tipos de billetera. Account conserva el código
 * como string para mantener compatibilidad con datos y exportaciones previas.
 */
#[ORM\Entity(repositoryClass: WalletTypeRepository::class)]
#[ORM\Table(name: 'tipo_billetera')]
#[ORM\UniqueConstraint(name: 'UNIQ_TIPO_BILLETERA_CODIGO', fields: ['codigo'])]
class WalletType
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 40)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 40)]
    #[Assert\Regex('/^[a-z0-9_-]{2,40}$/', message: 'El código debe usar minúsculas, números, guiones o guiones bajos.')]
    private ?string $codigo = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $nombre = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $descripcion = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50)]
    private ?string $icono = null;

    #[ORM\Column]
    private bool $activo = true;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCodigo(): ?string
    {
        return $this->codigo;
    }

    public function setCodigo(string $codigo): static
    {
        $this->codigo = mb_strtolower(trim($codigo));

        return $this;
    }

    public function getNombre(): ?string
    {
        return $this->nombre;
    }

    public function setNombre(string $nombre): static
    {
        $this->nombre = trim($nombre);

        return $this;
    }

    public function getDescripcion(): ?string
    {
        return $this->descripcion;
    }

    public function setDescripcion(?string $descripcion): static
    {
        $this->descripcion = null === $descripcion || '' === trim($descripcion) ? null : trim($descripcion);

        return $this;
    }

    public function getIcono(): ?string
    {
        return $this->icono;
    }

    public function setIcono(?string $icono): static
    {
        $this->icono = null === $icono || '' === trim($icono) ? null : trim($icono);

        return $this;
    }

    public function isActivo(): bool
    {
        return $this->activo;
    }

    public function getActivo(): bool
    {
        return $this->activo;
    }

    public function setActivo(bool $activo): static
    {
        $this->activo = $activo;

        return $this;
    }

    public function getChoiceLabel(): string
    {
        return \sprintf('%s · %s', $this->nombre ?? '', $this->codigo ?? '');
    }

    public function __toString(): string
    {
        return $this->getChoiceLabel();
    }
}
