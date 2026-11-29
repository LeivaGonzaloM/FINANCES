<?php

namespace App\Entity;

use App\Repository\CurrencyRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Catálogo administrable de monedas. El código se conserva como string en
 * Account para no romper el snapshot offline ni las exportaciones históricas.
 */
#[ORM\Entity(repositoryClass: CurrencyRepository::class)]
#[ORM\Table(name: 'moneda')]
#[ORM\UniqueConstraint(name: 'UNIQ_MONEDA_CODIGO', fields: ['codigo'])]
class Currency
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 10)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 10)]
    #[Assert\Regex('/^[A-Z]{2,10}$/', message: 'El código debe tener entre 2 y 10 letras mayúsculas.')]
    private ?string $codigo = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 80)]
    private ?string $nombre = null;

    #[ORM\Column(length: 10, nullable: true)]
    #[Assert\Length(max: 10)]
    private ?string $simbolo = null;

    #[ORM\Column(options: ['default' => 2])]
    #[Assert\Range(min: 0, max: 4)]
    private int $decimales = 2;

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
        $this->codigo = mb_strtoupper(trim($codigo));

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

    public function getSimbolo(): ?string
    {
        return $this->simbolo;
    }

    public function setSimbolo(?string $simbolo): static
    {
        $this->simbolo = null === $simbolo || '' === trim($simbolo) ? null : trim($simbolo);

        return $this;
    }

    public function getDecimales(): int
    {
        return $this->decimales;
    }

    public function setDecimales(int $decimales): static
    {
        $this->decimales = $decimales;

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
