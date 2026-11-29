<?php

namespace App\Entity;

use App\Repository\PersonaRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PersonaRepository::class)]
class Persona
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $nombre = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $apellido = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    private ?string $dni = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $telefono = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    private ?string $direccion = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Regex(
        pattern: '~^(?:https?://\S+|data:image/\S+|/\S*|[A-Za-z0-9._-]+\.(?:jpe?g|png|webp|gif))$~i',
        message: 'La foto debe ser una URL válida o una imagen subida desde el dispositivo.',
    )]
    #[Assert\Length(max: 255)]
    private ?string $fotoPerfil = null;

    #[ORM\Column(length: 50)]
    #[Assert\Choice(choices: ['personal', 'empresarial'], message: 'El tipo de perfil debe ser personal o empresarial.')]
    private ?string $tipoPerfil = 'personal';

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\When(
        expression: 'this.getTipoPerfil() === "empresarial"',
        constraints: new Assert\NotBlank(message: 'La razón social es obligatoria para perfiles empresariales.'),
    )]
    private ?string $razonSocial = null;

    #[ORM\OneToOne(inversedBy: 'persona', cascade: ['persist'])]
    #[ORM\JoinColumn(name: 'usuario_id', referencedColumnName: 'id', nullable: false)]
    private ?User $user = null;

    public function __toString(): string
    {
        $nombreCompleto = trim(sprintf('%s %s', $this->nombre ?? '', $this->apellido ?? ''));

        return '' !== $nombreCompleto ? $nombreCompleto : 'Perfil sin nombre';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNombre(): ?string
    {
        return $this->nombre;
    }

    public function setNombre(string $nombre): static
    {
        $this->nombre = $nombre;

        return $this;
    }

    public function getApellido(): ?string
    {
        return $this->apellido;
    }

    public function setApellido(string $apellido): static
    {
        $this->apellido = $apellido;

        return $this;
    }

    public function getDni(): ?string
    {
        return $this->dni;
    }

    public function setDni(string $dni): static
    {
        $this->dni = $dni;

        return $this;
    }

    public function getTelefono(): ?string
    {
        return $this->telefono;
    }

    public function setTelefono(?string $telefono): static
    {
        $this->telefono = $telefono;

        return $this;
    }

    public function getDireccion(): ?string
    {
        return $this->direccion;
    }

    public function setDireccion(string $direccion): static
    {
        $this->direccion = $direccion;

        return $this;
    }

    public function getFotoPerfil(): ?string
    {
        return $this->fotoPerfil;
    }

    public function setFotoPerfil(?string $fotoPerfil): static
    {
        $this->fotoPerfil = $fotoPerfil;

        return $this;
    }

    public function getTipoPerfil(): ?string
    {
        return $this->tipoPerfil;
    }

    public function setTipoPerfil(string $tipoPerfil): static
    {
        $this->tipoPerfil = $tipoPerfil;

        return $this;
    }

    public function getRazonSocial(): ?string
    {
        return $this->razonSocial;
    }

    public function setRazonSocial(?string $razonSocial): static
    {
        $this->razonSocial = $razonSocial;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(User $user): static
    {
        $this->user = $user;

        return $this;
    }
}
