<?php

namespace App\Entity;

use App\Repository\ShortcutRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Suscripción o movimiento recurrente: define un gasto/ingreso fijo mensual,
 * avisa antes del débito y, si el usuario lo elige, registra el movimiento
 * automáticamente una vez por período. El botón "Registrar ahora" conserva el
 * comportamiento original de precargar el formulario.
 */
#[ORM\Entity(repositoryClass: ShortcutRepository::class)]
#[ORM\Table(name: 'atajo')]
#[ORM\HasLifecycleCallbacks]
class Shortcut
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'El nombre del atajo es obligatorio.')]
    #[Assert\Length(max: 80)]
    private ?string $nombre = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'Selecciona un ícono para el atajo.')]
    #[Assert\Regex('/^bi bi-[a-z0-9-]+$/', message: 'El ícono debe ser una clase válida de Bootstrap Icons.')]
    private ?string $icono = 'bi bi-lightning-charge';

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: ['gasto', 'ingreso'], message: 'El atajo debe ser de gasto o ingreso.')]
    private ?string $tipo = 'gasto';

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'El monto del atajo es obligatorio.')]
    #[Assert\Type(type: 'numeric')]
    #[Assert\GreaterThan(value: 0, message: 'El monto debe ser mayor que cero.')]
    private ?string $monto = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $descripcion = null;

    #[ORM\Column(options: ['default' => 1])]
    #[Assert\Range(min: 1, max: 31, notInRangeMessage: 'Elegí un día entre 1 y 31.')]
    private int $dia = 1;

    #[ORM\Column(options: ['default' => 1])]
    private bool $activo = true;

    #[ORM\Column(options: ['default' => 0])]
    private bool $autoRegistrar = false;

    #[ORM\Column(options: ['default' => 3])]
    #[Assert\Range(min: 0, max: 30, notInRangeMessage: 'El aviso debe ser entre 0 y 30 días.')]
    private int $avisoDias = 3;

    #[ORM\Column(length: 16, nullable: true)]
    private ?string $ultimoAvisoPeriodo = null;

    #[ORM\Column(length: 16, nullable: true)]
    private ?string $ultimoRegistroPeriodo = null;

    #[ORM\Column(name: 'fecha_creacion', options: ['default' => 'CURRENT_TIMESTAMP'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\ManyToOne(inversedBy: 'shortcuts')]
    #[ORM\JoinColumn(name: 'usuario_id', referencedColumnName: 'id', nullable: false)]
    #[Assert\NotNull]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'shortcuts')]
    #[ORM\JoinColumn(name: 'cuenta_id', referencedColumnName: 'id', nullable: false)]
    #[Assert\NotNull]
    private ?Account $account = null;

    #[ORM\ManyToOne(inversedBy: 'shortcuts')]
    #[ORM\JoinColumn(name: 'categoria_id', referencedColumnName: 'id', nullable: true)]
    private ?Category $category = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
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

    public function getIcono(): ?string
    {
        return $this->icono;
    }

    public function setIcono(string $icono): static
    {
        $this->icono = $icono;

        return $this;
    }

    public function getTipo(): ?string
    {
        return $this->tipo;
    }

    public function setTipo(string $tipo): static
    {
        $this->tipo = $tipo;

        return $this;
    }

    public function getMonto(): ?string
    {
        return $this->monto;
    }

    public function setMonto(string $monto): static
    {
        $this->monto = $monto;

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

    public function getDia(): int
    {
        return $this->dia;
    }

    public function setDia(int $dia): static
    {
        $this->dia = $dia;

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

    public function isAutoRegistrar(): bool
    {
        return $this->autoRegistrar;
    }

    public function getAutoRegistrar(): bool
    {
        return $this->autoRegistrar;
    }

    public function setAutoRegistrar(bool $autoRegistrar): static
    {
        $this->autoRegistrar = $autoRegistrar;

        return $this;
    }

    public function getAvisoDias(): int
    {
        return $this->avisoDias;
    }

    public function setAvisoDias(int $avisoDias): static
    {
        $this->avisoDias = $avisoDias;

        return $this;
    }

    public function getUltimoAvisoPeriodo(): ?string
    {
        return $this->ultimoAvisoPeriodo;
    }

    public function setUltimoAvisoPeriodo(?string $ultimoAvisoPeriodo): static
    {
        $this->ultimoAvisoPeriodo = $ultimoAvisoPeriodo;

        return $this;
    }

    public function getUltimoRegistroPeriodo(): ?string
    {
        return $this->ultimoRegistroPeriodo;
    }

    public function setUltimoRegistroPeriodo(?string $ultimoRegistroPeriodo): static
    {
        $this->ultimoRegistroPeriodo = $ultimoRegistroPeriodo;

        return $this;
    }

    /**
     * Vencimiento mensual dentro del mes de $hoy. Si el día configurado no
     * existe (por ejemplo, 31 en febrero), se usa el último día del mes.
     */
    public function vencimientoPara(\DateTimeImmutable $hoy): \DateTimeImmutable
    {
        $anio = (int) $hoy->format('Y');
        $mes = (int) $hoy->format('m');
        $dia = min(max(1, $this->dia), (int) $hoy->format('t'));

        return $hoy->setDate($anio, $mes, $dia)->setTime(0, 0, 0);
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

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    #[ORM\PrePersist]
    public function ensureDefaults(): void
    {
        $this->createdAt ??= new \DateTimeImmutable();
    }

    #[Assert\Callback]
    public function validateOwnership(ExecutionContextInterface $context): void
    {
        if (null !== $this->user && null !== $this->account && $this->account->getUser() !== $this->user) {
            $context->buildViolation('La cuenta seleccionada no pertenece al usuario del atajo.')
                ->atPath('account')
                ->addViolation();
        }

        if (null !== $this->user && null !== $this->category && null !== $this->category->getUser() && $this->category->getUser() !== $this->user) {
            $context->buildViolation('La categoría seleccionada no pertenece al usuario del atajo.')
                ->atPath('category')
                ->addViolation();
        }
    }
}
