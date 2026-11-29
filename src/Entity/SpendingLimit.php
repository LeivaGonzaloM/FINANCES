<?php

namespace App\Entity;

use App\Repository\SpendingLimitRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Límite de gasto por período. Si no tiene categoría, aplica a todos los gastos.
 */
#[ORM\Entity(repositoryClass: SpendingLimitRepository::class)]
#[ORM\Table(name: 'limite_gasto')]
#[ORM\HasLifecycleCallbacks]
class SpendingLimit
{
    public const PERIOD_DAY = 'dia';
    public const PERIOD_MONTH = 'mes';
    public const PERIOD_YEAR = 'anio';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Poné un nombre para el límite.')]
    #[Assert\Length(max: 80)]
    private string $nombre = 'Límite de gasto';

    #[ORM\Column(length: 10)]
    #[Assert\Choice(choices: [self::PERIOD_DAY, self::PERIOD_MONTH, self::PERIOD_YEAR])]
    private string $periodo = self::PERIOD_MONTH;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    #[Assert\NotBlank(message: 'Indicá el monto máximo.')]
    #[Assert\Type(type: 'numeric')]
    #[Assert\GreaterThan(value: 0, message: 'El límite debe ser mayor que cero.')]
    private string $montoLimite = '0.00';

    #[ORM\Column(options: ['default' => true])]
    private bool $activo = true;

    /**
     * Clave del período ya alertado (2026-11, 2026, 2026-11-17) para no repetir avisos.
     */
    #[ORM\Column(length: 16, nullable: true)]
    private ?string $alertaPeriodo = null;

    #[ORM\Column(name: 'fecha_creacion')]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\ManyToOne(inversedBy: 'spendingLimits')]
    #[ORM\JoinColumn(name: 'usuario_id', referencedColumnName: 'id', nullable: false)]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'spendingLimits')]
    #[ORM\JoinColumn(name: 'categoria_id', referencedColumnName: 'id', nullable: true)]
    private ?Category $category = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return $this->nombre ?: 'Límite de gasto';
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

    public function getPeriodo(): string
    {
        return $this->periodo;
    }

    public function setPeriodo(string $periodo): static
    {
        $this->periodo = $periodo;

        return $this;
    }

    public function getPeriodoLabel(): string
    {
        return match ($this->periodo) {
            self::PERIOD_DAY => 'Por día',
            self::PERIOD_MONTH => 'Por mes',
            self::PERIOD_YEAR => 'Por año',
            default => ucfirst($this->periodo),
        };
    }

    public function getMontoLimite(): string
    {
        return $this->montoLimite;
    }

    public function setMontoLimite(string $montoLimite): static
    {
        $this->montoLimite = $montoLimite;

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

    public function getAlertaPeriodo(): ?string
    {
        return $this->alertaPeriodo;
    }

    public function setAlertaPeriodo(?string $alertaPeriodo): static
    {
        $this->alertaPeriodo = $alertaPeriodo;

        return $this;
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

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }
}
