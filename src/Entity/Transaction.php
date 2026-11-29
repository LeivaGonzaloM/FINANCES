<?php

namespace App\Entity;

use App\Repository\TransactionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: TransactionRepository::class)]
#[ORM\Table(name: 'movimiento')]
#[ORM\Index(name: 'IDX_MOVIMIENTO_FECHA', columns: ['fecha'])]
#[ORM\HasLifecycleCallbacks]
class Transaction
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotBlank]
    #[Assert\Type(type: 'numeric')]
    private ?string $monto = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: ['gasto', 'ingreso', 'transferencia'], message: 'Selecciona un tipo de movimiento válido.')]
    private ?string $tipo = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $descripcion = null;

    #[ORM\Column(options: ['default' => 'CURRENT_TIMESTAMP'])]
    private ?\DateTime $fecha = null;

    #[ORM\Column(name: 'uuid_sin_conexion', length: 36, unique: true)]
    private ?string $uuidOffline = null;

    #[ORM\Column(options: ['default' => 0])]
    private ?bool $sincronizado = false;

    #[ORM\ManyToOne(inversedBy: 'transactions')]
    #[ORM\JoinColumn(name: 'usuario_id', referencedColumnName: 'id', nullable: false)]
    #[Assert\NotNull]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'transactions')]
    #[ORM\JoinColumn(name: 'cuenta_id', referencedColumnName: 'id', nullable: false)]
    #[Assert\NotNull]
    private ?Account $account = null;

    #[ORM\ManyToOne(inversedBy: 'transactions')]
    #[ORM\JoinColumn(name: 'categoria_id', referencedColumnName: 'id', nullable: true)]
    private ?Category $category = null;

    public function __construct()
    {
        $this->fecha = new \DateTime();
        $this->uuidOffline = self::generateUuid();
    }

    public function __toString(): string
    {
        if ($this->descripcion) {
            return $this->descripcion;
        }

        return trim(sprintf('%s %s', $this->tipo ?? 'Movimiento', $this->monto ?? ''));
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getTipo(): ?string
    {
        return $this->tipo;
    }

    public function setTipo(string $tipo): static
    {
        $this->tipo = $tipo;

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

    public function getFecha(): ?\DateTime
    {
        return $this->fecha;
    }

    public function setFecha(\DateTime $fecha): static
    {
        $this->fecha = $fecha;

        return $this;
    }

    public function getUuidOffline(): ?string
    {
        return $this->uuidOffline;
    }

    public function setUuidOffline(string $uuidOffline): static
    {
        $this->uuidOffline = $uuidOffline;

        return $this;
    }

    public function isSincronizado(): ?bool
    {
        return $this->sincronizado;
    }

    public function setSincronizado(bool $sincronizado): static
    {
        $this->sincronizado = $sincronizado;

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
        $this->fecha ??= new \DateTime();
        $this->uuidOffline ??= self::generateUuid();
        $this->sincronizado ??= false;
    }

    #[Assert\Callback]
    public function validateOwnership(ExecutionContextInterface $context): void
    {
        if (null !== $this->user && null !== $this->account && $this->account->getUser() !== $this->user) {
            $context->buildViolation('La cuenta seleccionada no pertenece al usuario del movimiento.')
                ->atPath('account')
                ->addViolation();
        }

        if (null !== $this->user && null !== $this->category && null !== $this->category->getUser() && $this->category->getUser() !== $this->user) {
            $context->buildViolation('La categoría seleccionada no pertenece al usuario del movimiento.')
                ->atPath('category')
                ->addViolation();
        }
    }

    private static function generateUuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = \chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = \chr((ord($bytes[8]) & 0x3F) | 0x80);
        $hex = bin2hex($bytes);

        return \sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12),
        );
    }
}
