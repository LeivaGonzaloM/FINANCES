<?php

namespace App\Entity;

use App\Repository\CategoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CategoryRepository::class)]
#[ORM\Table(name: 'categoria')]
class Category
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $nombre = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: ['gasto', 'ingreso'], message: 'El tipo debe ser gasto o ingreso.')]
    private ?string $tipo = null;

    #[ORM\Column(length: 10, nullable: true)]
    #[Assert\Regex('/^#[0-9a-fA-F]{6}$/', message: 'El color debe ser hexadecimal (#RRGGBB).')]
    private ?string $colorHex = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $icono = null;

    #[ORM\ManyToOne(inversedBy: 'categories')]
    #[ORM\JoinColumn(name: 'usuario_id', referencedColumnName: 'id', nullable: true)]
    private ?User $user = null;

    /**
     * @var Collection<int, Transaction>
     */
    #[ORM\OneToMany(targetEntity: Transaction::class, mappedBy: 'category')]
    private Collection $transactions;

    /**
     * @var Collection<int, Shortcut>
     */
    #[ORM\OneToMany(targetEntity: Shortcut::class, mappedBy: 'category')]
    private Collection $shortcuts;

    /**
     * @var Collection<int, SpendingLimit>
     */
    #[ORM\OneToMany(targetEntity: SpendingLimit::class, mappedBy: 'category')]
    private Collection $spendingLimits;

    public function __construct()
    {
        $this->transactions = new ArrayCollection();
        $this->shortcuts = new ArrayCollection();
        $this->spendingLimits = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->nombre ?: 'Categoría sin nombre';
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
        $this->tipo = $tipo;

        return $this;
    }

    public function getColorHex(): ?string
    {
        return $this->colorHex;
    }

    public function setColorHex(?string $colorHex): static
    {
        $this->colorHex = $colorHex;

        return $this;
    }

    public function getIcono(): ?string
    {
        return $this->icono;
    }

    public function setIcono(?string $icono): static
    {
        $this->icono = $icono;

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
            $transaction->setCategory($this);
        }

        return $this;
    }

    public function removeTransaction(Transaction $transaction): static
    {
        if ($this->transactions->removeElement($transaction)) {
            // set the owning side to null (unless already changed)
            if ($transaction->getCategory() === $this) {
                $transaction->setCategory(null);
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
            $shortcut->setCategory($this);
        }

        return $this;
    }

    public function removeShortcut(Shortcut $shortcut): static
    {
        if ($this->shortcuts->removeElement($shortcut)) {
            if ($shortcut->getCategory() === $this) {
                $shortcut->setCategory(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, SpendingLimit>
     */
    public function getSpendingLimits(): Collection
    {
        return $this->spendingLimits;
    }
}
