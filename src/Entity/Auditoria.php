<?php

namespace App\Entity;

use App\Repository\AuditoriaRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AuditoriaRepository::class)]
class Auditoria
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    private ?string $accion = null;

    #[ORM\Column(length: 100)]
    private ?string $entidadAfectada = null;

    #[ORM\Column(nullable: true)]
    private ?int $entidadId = null;

    #[ORM\Column(nullable: true)]
    private ?array $datosAnteriores = null;

    #[ORM\Column(nullable: true)]
    private ?array $datosNuevos = null;

    #[ORM\Column(name: 'direccion_ip', length: 45, nullable: true)]
    private ?string $ipAddress = null;

    #[ORM\Column(name: 'agente_usuario', type: Types::TEXT, nullable: true)]
    private ?string $userAgent = null;

    #[ORM\Column]
    private ?\DateTime $fechaHora = null;

    #[ORM\ManyToOne(inversedBy: 'auditorias')]
    #[ORM\JoinColumn(name: 'usuario_id', referencedColumnName: 'id', nullable: true)]
    private ?User $user = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAccion(): ?string
    {
        return $this->accion;
    }

    public function setAccion(string $accion): static
    {
        $this->accion = $accion;

        return $this;
    }

    public function getEntidadAfectada(): ?string
    {
        return $this->entidadAfectada;
    }

    public function setEntidadAfectada(string $entidadAfectada): static
    {
        $this->entidadAfectada = $entidadAfectada;

        return $this;
    }

    public function getEntidadId(): ?int
    {
        return $this->entidadId;
    }

    public function setEntidadId(?int $entidadId): static
    {
        $this->entidadId = $entidadId;

        return $this;
    }

    public function getDatosAnteriores(): ?array
    {
        return $this->datosAnteriores;
    }

    public function setDatosAnteriores(?array $datosAnteriores): static
    {
        $this->datosAnteriores = $datosAnteriores;

        return $this;
    }

    public function getDatosNuevos(): ?array
    {
        return $this->datosNuevos;
    }

    public function setDatosNuevos(?array $datosNuevos): static
    {
        $this->datosNuevos = $datosNuevos;

        return $this;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function setIpAddress(?string $ipAddress): static
    {
        $this->ipAddress = $ipAddress;

        return $this;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function setUserAgent(?string $userAgent): static
    {
        $this->userAgent = $userAgent;

        return $this;
    }

    public function getFechaHora(): ?\DateTime
    {
        return $this->fechaHora;
    }

    public function setFechaHora(\DateTime $fechaHora): static
    {
        $this->fechaHora = $fechaHora;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }
}
