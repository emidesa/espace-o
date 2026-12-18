<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use App\Repository\UserRepository;
use App\State\MeProvider;
use App\State\UserRegistrationProcessor;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Utilisateur
 *
 * POST /api/users : inscription. Le processor hache le mot de passe
 * et fixe les valeurs que le visiteur ne choisit pas (rôle, email non vérifié, date des CGU).
 * GET /api/me : l'utilisateur connecté.
 */
#[ApiResource(
    operations: [
        new Post(processor: UserRegistrationProcessor::class),
        // Utilisateur connecté ; réservé aux utilisateurs connectés (voir security.yaml)
        new Get(uriTemplate: '/me', provider: MeProvider::class),
    ],
    normalizationContext: ['groups' => ['user:read']],
    denormalizationContext: ['groups' => ['user:write']],
)]
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'uniq_user_pseudo', columns: ['pseudo'])]
#[ORM\UniqueConstraint(name: 'uniq_user_email', columns: ['email'])]
#[UniqueEntity(fields: ['pseudo'], message: 'Ce pseudonyme est déjà utilisé.')]
#[UniqueEntity(fields: ['email'], message: 'Cet email est déjà utilisé.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(options: ['unsigned' => true])]
    #[Groups(['user:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 30)]
    #[Assert\NotBlank(message: 'Le pseudonyme est obligatoire.')]
    #[Assert\Length(min: 3, max: 30, minMessage: 'Le pseudonyme doit faire au moins 3 caractères.', maxMessage: 'Le pseudonyme doit faire au plus 30 caractères.')]
    #[Groups(['user:read', 'user:write'])]
    private ?string $pseudo = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: "L'email est obligatoire.")]
    #[Assert\Email(message: "L'email n'est pas valide.")]
    #[Groups(['user:read', 'user:write'])]
    private ?string $email = null;

    /** Empreinte du mot de passe (jamais le mot de passe en clair) */
    #[ORM\Column(length: 255)]
    private ?string $password = null;

    /** Mot de passe saisi : utilisé pour calculer l'empreinte, jamais enregistré en base */
    #[Assert\NotBlank(message: 'Le mot de passe est obligatoire.')]
    #[Assert\Length(min: 12, minMessage: 'Le mot de passe doit faire au moins 12 caractères.')]
    #[Groups(['user:write'])]
    private ?string $plainPassword = null;

    #[ORM\Column(length: 20)]
    private string $role = 'ROLE_USER';

    #[ORM\Column(type: 'smallint', options: ['unsigned' => true])]
    #[Assert\NotNull(message: 'Choisis ton niveau de confort.')]
    #[Assert\Range(min: 1, max: 3, notInRangeMessage: 'Le niveau doit être 1, 2 ou 3.')]
    #[Groups(['user:read', 'user:write'])]
    private ?int $comfortLevel = null;

    #[ORM\Column]
    private bool $isVerified = false;

    #[ORM\Column]
    private bool $isBlocked = false;

    #[ORM\Column]
    private ?\DateTimeImmutable $cguAcceptedAt = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastLoginAt = null;

    /** Case « J'ai au moins 15 ans » : vérifiée, jamais enregistrée */
    #[Assert\IsTrue(message: 'Tu dois avoir au moins 15 ans pour créer un compte.')]
    #[Groups(['user:write'])]
    private bool $ageConfirmed = false;

    /** Case « J'accepte les CGU » : sa date est enregistrée dans cguAcceptedAt */
    #[Assert\IsTrue(message: "Tu dois accepter les conditions d'utilisation.")]
    #[Groups(['user:write'])]
    private bool $cguAccepted = false;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPseudo(): ?string
    {
        return $this->pseudo;
    }

    public function setPseudo(string $pseudo): void
    {
        $this->pseudo = $pseudo;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(string $plainPassword): void
    {
        $this->plainPassword = $plainPassword;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function getComfortLevel(): ?int
    {
        return $this->comfortLevel;
    }

    public function setComfortLevel(int $comfortLevel): void
    {
        $this->comfortLevel = $comfortLevel;
    }

    public function isVerified(): bool
    {
        return $this->isVerified;
    }

    /** Appelé quand l'utilisateur clique sur un lien de vérification valide */
    public function markAsVerified(): void
    {
        $this->isVerified = true;
    }

    public function isBlocked(): bool
    {
        return $this->isBlocked;
    }

    public function getCguAcceptedAt(): ?\DateTimeImmutable
    {
        return $this->cguAcceptedAt;
    }

    public function setCguAcceptedAt(\DateTimeImmutable $cguAcceptedAt): void
    {
        $this->cguAcceptedAt = $cguAcceptedAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getLastLoginAt(): ?\DateTimeImmutable
    {
        return $this->lastLoginAt;
    }

    public function isAgeConfirmed(): bool
    {
        return $this->ageConfirmed;
    }

    public function setAgeConfirmed(bool $ageConfirmed): void
    {
        $this->ageConfirmed = $ageConfirmed;
    }

    public function isCguAccepted(): bool
    {
        return $this->cguAccepted;
    }

    public function setCguAccepted(bool $cguAccepted): void
    {
        $this->cguAccepted = $cguAccepted;
    }

    // --- Méthodes demandées par le composant Security de Symfony ---

    /** Identifiant de connexion : l'email */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * Symfony attend une liste de rôles ; un utilisateur n'en a qu'un.
     * ROLE_VERIFIED s'ajoute quand l'email est vérifié : les actions de contribution l'exigent.
     */
    public function getRoles(): array
    {
        $roles = [$this->role];
        if ($this->isVerified) {
            $roles[] = 'ROLE_VERIFIED';
        }

        return $roles;
    }

    /** Efface le mot de passe en clair une fois qu'il n'est plus utile. */
    public function eraseCredentials(): void
    {
        $this->plainPassword = null;
    }
}
