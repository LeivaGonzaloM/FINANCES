<?php

namespace App\Entity;

use App\Repository\AccountRepository;
use App\Validator\CurrencyCode;
use App\Validator\WalletTypeCode;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: AccountRepository::class)]
#[ORM\Table(name: 'cuenta')]
class Account
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $nombre = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    #[WalletTypeCode]
    private ?string $tipo = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\Type(type: 'numeric')]
    private ?string $saldoInicial = '0.00';

    #[ORM\Column(length: 10)]
    #[Assert\NotBlank]
    #[CurrencyCode]
    private ?string $moneda = 'ARS';

    #[ORM\ManyToOne(inversedBy: 'accounts')]
    #[ORM\JoinColumn(name: 'usuario_id', referencedColumnName: 'id', nullable: false)]
    #[Assert\NotNull]
    private ?User $user = null;

    /**
     * @var Collection<int, Transaction>
     */
    #[ORM\OneToMany(targetEntity: Transaction::class, mappedBy: 'account')]
    private Collection $transactions;

    /**
     * @var Collection<int, Shortcut>
     */
    #[ORM\OneToMany(targetEntity: Shortcut::class, mappedBy: 'account')]
    private Collection $shortcuts;

    /**
     * @var Collection<int, SavingsGoal>
     */
    #[ORM\OneToMany(targetEntity: SavingsGoal::class, mappedBy: 'account')]
    private Collection $savingsGoals;

    public function __construct()
    {
        $this->transactions = new ArrayCollection();
        $this->shortcuts = new ArrayCollection();
        $this->savingsGoals = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->nombre ?: 'Cuenta sin nombre';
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

    public function getTipo(): ?string
    {
        return $this->tipo;
    }

    public function setTipo(string $tipo): static
    {
        $this->tipo = mb_strtolower(trim($tipo));

        return $this;
    }

    public function getSaldoInicial(): ?string
    {
        return $this->saldoInicial;
    }

    public function setSaldoInicial(string $saldoInicial): static
    {
        $this->saldoInicial = $saldoInicial;

        return $this;
    }

    public function getMoneda(): ?string
    {
        return $this->moneda;
    }

    public function setMoneda(string $moneda): static
    {
        $this->moneda = mb_strtoupper(trim($moneda));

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

    /**
     * @return Collection<int, Transaction>
     */
    public function getTransactions(): Collection
    {
        return $this->transactions;
    }

    public function addTransaction(Transaction $transaction): static
    {
        if (!$this->transactions->contains($transaction)) {
            $this->transactions->add($transaction);
            $transaction->setAccount($this);
        }

        return $this;
    }

    public function removeTransaction(Transaction $transaction): static
    {
        if ($this->transactions->removeElement($transaction)) {
            if ($transaction->getAccount() === $this) {
                $transaction->setAccount(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Shortcut>
     */
    public function getShortcuts(): Collection
    {
        return $this->shortcuts;
    }

    public function addShortcut(Shortcut $shortcut): static
    {
        if (!$this->shortcuts->contains($shortcut)) {
            $this->shortcuts->add($shortcut);
            $shortcut->setAccount($this);
        }

        return $this;
    }

    public function removeShortcut(Shortcut $shortcut): static
    {
        if ($this->shortcuts->removeElement($shortcut)) {
            if ($shortcut->getAccount() === $this) {
                $shortcut->setAccount(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, SavingsGoal>
     */
    public function getSavingsGoals(): Collection
    {
        return $this->savingsGoals;
    }
}
