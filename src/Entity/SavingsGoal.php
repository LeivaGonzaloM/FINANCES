<?php

namespace App\Entity;

use App\Repository\SavingsGoalRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Objetivo de ahorro. El progreso se guarda en montoActual y puede sumarse
 * desde la acción rápida "Aportar".
 */
#[ORM\Entity(repositoryClass: SavingsGoalRepository::class)]
#[ORM\Table(name: 'objetivo_ahorro')]
#[ORM\HasLifecycleCallbacks]
class SavingsGoal
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Poné un nombre al objetivo.')]
    #[Assert\Length(max: 100)]
    private string $nombre = '';

    #[ORM\Column(length: 50)]
    private string $icono = 'bi bi-piggy-bank';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $descripcion = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    #[Assert\NotBlank(message: 'Indicá cuánto querés ahorrar.')]
    #[Assert\Type(type: 'numeric')]
    #[Assert\GreaterThan(value: 0, message: 'El objetivo debe ser mayor que cero.')]
    private string $montoObjetivo = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2, options: ['default' => '0.00'])]
    #[Assert\Type(type: 'numeric')]
    #[Assert\GreaterThanOrEqual(value: 0, message: 'El monto ahorrado no puede ser negativo.')]
    private string $montoActual = '0.00';

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $fechaObjetivo = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $completada = false;

    #[ORM\Column(name: 'fecha_creacion')]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\ManyToOne(inversedBy: 'savingsGoals')]
    #[ORM\JoinColumn(name: 'usuario_id', referencedColumnName: 'id', nullable: false)]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'savingsGoals')]
    #[ORM\JoinColumn(name: 'cuenta_id', referencedColumnName: 'id', nullable: true)]
    private ?Account $account = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return $this->nombre ?: 'Objetivo de ahorro';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function setNombre(string $nombre): static
    {
        $this->nombre = $nombre;

        return $this;
    }

    public function getIcono(): string
    {
        return $this->icono;
    }

    public function setIcono(string $icono): static
    {
        $this->icono = $icono;

        return $this;
    }

    public function getDescripcion(): ?string
    {
        return $this->descripcion;
    }

    public function setDescripcion(?string $descripcion): static
    {
        $this->descripcion = $descripcion;

        return $this;
    }

    public function getMontoObjetivo(): string
    {
        return $this->montoObjetivo;
    }

    public function setMontoObjetivo(string $montoObjetivo): static
    {
        $this->montoObjetivo = $montoObjetivo;

        return $this;
    }

    public function getMontoActual(): string
    {
        return $this->montoActual;
    }

    public function setMontoActual(string $montoActual): static
    {
        $this->montoActual = $montoActual;

        return $this;
    }

    public function getFechaObjetivo(): ?\DateTimeInterface
    {
        return $this->fechaObjetivo;
    }

    public function setFechaObjetivo(?\DateTimeInterface $fechaObjetivo): static
    {
        $this->fechaObjetivo = $fechaObjetivo;

        return $this;
    }

    public function isCompletada(): bool
    {
        return $this->completada;
    }

    public function getCompletada(): bool
    {
        return $this->completada;
    }

    public function setCompletada(bool $completada): static
    {
        $this->completada = $completada;

        return $this;
    }

    public function getProgreso(): float
    {
        $objetivo = (float) $this->montoObjetivo;
        if ($objetivo <= 0.0) {
            return 0.0;
        }

        return round(((float) $this->montoActual / $objetivo) * 100, 1);
    }

    public function getRestante(): float
    {
        return max(0.0, (float) $this->montoObjetivo - (float) $this->montoActual);
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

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

    public function getAccount(): ?Account
    {
        return $this->account;
    }

    public function setAccount(?Account $account): static
    {
        $this->account = $account;

        return $this;
    }
}
