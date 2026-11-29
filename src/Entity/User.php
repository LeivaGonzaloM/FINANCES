<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;


#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'usuario')]
#[ORM\UniqueConstraint(name: 'UNIQ_USUARIO_CORREO', fields: ['email'])]
#[ORM\UniqueConstraint(name: 'UNIQ_USUARIO_NOMBRE', fields: ['username'])]
#[UniqueEntity(fields: ['email'], message: 'Ya existe una cuenta registrada con este correo electrónico.')]
#[UniqueEntity(fields: ['username'], message: 'Este nombre de usuario ya está en uso.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'correo_electronico', length: 180)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column(name: 'contrasena')]
    private ?string $password = null;

    #[ORM\Column(name: 'nombre_usuario', length: 180)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 180)]
    private ?string $username = null;

    #[ORM\Column(name: 'activo', options: ['default' => 1])]
    private ?bool $isActive = true;

    #[ORM\Column(name: 'configuracion_tema', type: 'json', nullable: true)]
    private ?array $themeConfig = null;

    public function getThemeConfig(): ?array
    {
        return $this->themeConfig;
    }

    public function setThemeConfig(?array $themeConfig): static
    {
        $this->themeConfig = $themeConfig;
        return $this;
    }

    #[ORM\Column(name: 'fecha_creacion', options: ['default' => 'CURRENT_TIMESTAMP'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\OneToOne(mappedBy: 'user', cascade: ['persist', 'remove'])]
    #[Assert\Valid]
    private ?Persona $persona = null;

    /**
     * @var Collection<int, Account>
     */
    #[ORM\OneToMany(targetEntity: Account::class, mappedBy: 'user', orphanRemoval: true)]
    #[Assert\Valid]
    private Collection $accounts;

    /**
     * @var Collection<int, Category>
     */
    #[ORM\OneToMany(targetEntity: Category::class, mappedBy: 'user')]
    private Collection $categories;

    /**
     * @var Collection<int, Transaction>
     */
    #[ORM\OneToMany(targetEntity: Transaction::class, mappedBy: 'user', orphanRemoval: true)]
    #[Assert\Valid]
    private Collection $transactions;

    /**
     * @var Collection<int, Shortcut>
     */
    #[ORM\OneToMany(targetEntity: Shortcut::class, mappedBy: 'user', orphanRemoval: true)]
    #[Assert\Valid]
    private Collection $shortcuts;

    /**
     * @var Collection<int, Auditoria>
     */
    #[ORM\OneToMany(targetEntity: Auditoria::class, mappedBy: 'user')]
    private Collection $auditorias;

    /**
     * @var Collection<int, Notification>
     */
    #[ORM\OneToMany(targetEntity: Notification::class, mappedBy: 'user', orphanRemoval: true)]
    private Collection $notifications;

    /**
     * @var Collection<int, SpendingLimit>
     */
    #[ORM\OneToMany(targetEntity: SpendingLimit::class, mappedBy: 'user', orphanRemoval: true)]
    private Collection $spendingLimits;

    /**
     * @var Collection<int, SavingsGoal>
     */
    #[ORM\OneToMany(targetEntity: SavingsGoal::class, mappedBy: 'user', orphanRemoval: true)]
    private Collection $savingsGoals;


    public function __construct()
    {
        $this->accounts = new ArrayCollection();
        $this->categories = new ArrayCollection();
        $this->transactions = new ArrayCollection();
        $this->shortcuts = new ArrayCollection();
        $this->auditorias = new ArrayCollection();
        $this->notifications = new ArrayCollection();
        $this->spendingLimits = new ArrayCollection();
        $this->savingsGoals = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return $this->username ?: $this->email ?: 'Usuario sin nombre';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Ensure the session doesn't contain actual password hashes by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0" . self::class . "\0password"] = hash('crc32c', $this->password);

        return $data;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): static
    {
        $this->username = $username;

        return $this;
    }

    public function isActive(): ?bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;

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

    public function getPersona(): ?Persona
    {
        return $this->persona;
    }

    public function setPersona(Persona $persona): static
    {
        // set the owning side of the relation if necessary
        if ($persona->getUser() !== $this) {
            $persona->setUser($this);
        }

        $this->persona = $persona;

        return $this;
    }

    /**
     * @return Collection<int, Account>
     */
    public function getAccounts(): Collection
    {
        return $this->accounts;
    }

    public function addAccount(Account $account): static
    {
        if (!$this->accounts->contains($account)) {
            $this->accounts->add($account);
            $account->setUser($this);
        }

        return $this;
    }

    public function removeAccount(Account $account): static
    {
        // La FK es NOT NULL: orphanRemoval se encarga de borrar la cuenta.
        $this->accounts->removeElement($account);

        return $this;
    }

    /**
     * @return Collection<int, Category>
     */
    public function getCategories(): Collection
    {
        return $this->categories;
    }

    public function addCategory(Category $category): static
    {
        if (!$this->categories->contains($category)) {
            $this->categories->add($category);
            $category->setUser($this);
        }

        return $this;
    }

    public function removeCategory(Category $category): static
    {
        if ($this->categories->removeElement($category)) {
            // set the owning side to null (unless already changed)
            if ($category->getUser() === $this) {
                $category->setUser(null);
            }
        }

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
            $transaction->setUser($this);
        }

        return $this;
    }

    public function removeTransaction(Transaction $transaction): static
    {
        // La FK es NOT NULL: orphanRemoval se encarga de borrar el movimiento.
        $this->transactions->removeElement($transaction);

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
            $shortcut->setUser($this);
        }

        return $this;
    }

    public function removeShortcut(Shortcut $shortcut): static
    {
        // La FK es NOT NULL: orphanRemoval se encarga de borrar el atajo.
        $this->shortcuts->removeElement($shortcut);

        return $this;
    }

    /**
     * @return Collection<int, Auditoria>
     */
    public function getAuditorias(): Collection
    {
        return $this->auditorias;
    }

    public function addAuditoria(Auditoria $auditoria): static
    {
        if (!$this->auditorias->contains($auditoria)) {
            $this->auditorias->add($auditoria);
            $auditoria->setUser($this);
        }

        return $this;
    }

    public function removeAuditoria(Auditoria $auditoria): static
    {
        if ($this->auditorias->removeElement($auditoria)) {
            // set the owning side to null (unless already changed)
            if ($auditoria->getUser() === $this) {
                $auditoria->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Notification>
     */
    public function getNotifications(): Collection
    {
        return $this->notifications;
    }

    public function addNotification(Notification $notification): static
    {
        if (!$this->notifications->contains($notification)) {
            $this->notifications->add($notification);
            $notification->setUser($this);
        }

        return $this;
    }

    public function removeNotification(Notification $notification): static
    {
        $this->notifications->removeElement($notification);

        return $this;
    }

    /**
     * @return Collection<int, SpendingLimit>
     */
    public function getSpendingLimits(): Collection
    {
        return $this->spendingLimits;
    }

    public function addSpendingLimit(SpendingLimit $spendingLimit): static
    {
        if (!$this->spendingLimits->contains($spendingLimit)) {
            $this->spendingLimits->add($spendingLimit);
            $spendingLimit->setUser($this);
        }

        return $this;
    }

    public function removeSpendingLimit(SpendingLimit $spendingLimit): static
    {
        $this->spendingLimits->removeElement($spendingLimit);

        return $this;
    }

    /**
     * @return Collection<int, SavingsGoal>
     */
    public function getSavingsGoals(): Collection
    {
        return $this->savingsGoals;
    }

    public function addSavingsGoal(SavingsGoal $savingsGoal): static
    {
        if (!$this->savingsGoals->contains($savingsGoal)) {
            $this->savingsGoals->add($savingsGoal);
            $savingsGoal->setUser($this);
        }

        return $this;
    }

    public function removeSavingsGoal(SavingsGoal $savingsGoal): static
    {
        $this->savingsGoals->removeElement($savingsGoal);

        return $this;
    }
}
