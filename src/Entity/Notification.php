<?php

namespace App\Entity;

use App\Repository\NotificationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Aviso interno mostrado en el centro de notificaciones del usuario.
 * Se usa tanto para avisos de administración (contacto) como para alertas
 * financieras (límites de gasto y objetivos de ahorro).
 */
#[ORM\Entity(repositoryClass: NotificationRepository::class)]
#[ORM\Table(name: 'notificacion')]
#[ORM\HasLifecycleCallbacks]
class Notification
{
    public const TYPE_CONTACT = 'contacto';
    public const TYPE_LIMIT = 'limite';
    public const TYPE_GOAL = 'ahorro';
    public const TYPE_REMINDER = 'recordatorio';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 40)]
    private string $tipo = 'sistema';

    #[ORM\Column(length: 140)]
    private string $titulo = '';

    #[ORM\Column(type: Types::TEXT)]
    private string $mensaje = '';

    /**
     * @var array<string, mixed>|null
     */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $datos = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $leido = false;

    #[ORM\Column(name: 'fecha_creacion')]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\ManyToOne(inversedBy: 'notifications')]
    #[ORM\JoinColumn(name: 'usuario_id', referencedColumnName: 'id', nullable: false)]
    private ?User $user = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return $this->titulo ?: 'Notificación';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTipo(): string
    {
        return $this->tipo;
    }

    public function setTipo(string $tipo): static
    {
        $this->tipo = $tipo;

        return $this;
    }

    public function getTipoLabel(): string
    {
        return match ($this->tipo) {
            self::TYPE_CONTACT => 'Contacto',
            self::TYPE_LIMIT => 'Límite de gasto',
            self::TYPE_GOAL => 'Ahorro y objetivos',
            self::TYPE_REMINDER => 'Suscripciones',
            default => 'Sistema',
        };
    }

    public function getTipoIcon(): string
    {
        return match ($this->tipo) {
            self::TYPE_CONTACT => 'bi bi-envelope-paper',
            self::TYPE_LIMIT => 'bi bi-exclamation-triangle',
            self::TYPE_GOAL => 'bi bi-piggy-bank',
            self::TYPE_REMINDER => 'bi bi-calendar-check',
            default => 'bi bi-bell-fill',
        };
    }

    public function getTitulo(): string
    {
        return $this->titulo;
    }

    public function setTitulo(string $titulo): static
    {
        $this->titulo = $titulo;

        return $this;
    }

    public function getMensaje(): string
    {
        return $this->mensaje;
    }

    public function setMensaje(string $mensaje): static
    {
        $this->mensaje = $mensaje;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getDatos(): ?array
    {
        return $this->datos;
    }

    /**
     * @param array<string, mixed>|null $datos
     */
    public function setDatos(?array $datos): static
    {
        $this->datos = $datos;

        return $this;
    }

    public function isLeido(): bool
    {
        return $this->leido;
    }

    public function getLeido(): bool
    {
        return $this->leido;
    }

    public function setLeido(bool $leido): static
    {
        $this->leido = $leido;

        return $this;
    }

    public function marcarLeida(): static
    {
        $this->leido = true;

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
}
