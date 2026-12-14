<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\Repository\SubcategoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use ApiPlatform\Metadata\ApiProperty;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * Sous-catégorie
 *
 * Exposée en lecture seule : GET /api/subcategories/{id} renvoie la sous-catégorie
 * avec ses critères applicables, leurs options et leurs poids.
 */
#[ApiResource(
    operations: [new Get()],
    normalizationContext: ['groups' => ['subcategory:read']],
)]
#[ORM\Entity(repositoryClass: SubcategoryRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_subcategory_slug', columns: ['slug'])]
// « Autre » existe dans chaque catégorie : le libellé n'est unique qu'à l'intérieur d'une catégorie.
#[ORM\UniqueConstraint(name: 'uniq_subcategory_label', columns: ['category_id', 'label'])]
class Subcategory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(options: ['unsigned' => true])]
    #[Groups(['subcategory:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Groups(['subcategory:read'])]
    private string $label;

    /** Unique sur toute la table */
    #[ORM\Column(length: 100)]
    #[Groups(['subcategory:read'])]
    private string $slug;

    // Pas de onDelete : MySQL applique RESTRICT, le référentiel ne change que par fixtures.
    #[ORM\ManyToOne(inversedBy: 'subcategories')]
    #[ORM\JoinColumn(nullable: false)]
    private Category $category;

    /** @var Collection<int, CriterionWeight> */
    #[ORM\OneToMany(targetEntity: CriterionWeight::class, mappedBy: 'subcategory')]
    // Les critères les plus importants d'abord.
    #[ORM\OrderBy(['weight' => 'DESC'])]
    #[Groups(['subcategory:read'])]
    #[SerializedName('criteria')]
    // Objet imbriqué sans URI propre : pas d'@id généré.
    #[ApiProperty(genId: false)]
    private Collection $criterionWeights;

    public function __construct(Category $category, string $label, string $slug)
    {
        $this->category = $category;
        $this->label = $label;
        $this->slug = $slug;
        $this->criterionWeights = new ArrayCollection();
        $category->addSubcategory($this);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getCategory(): Category
    {
        return $this->category;
    }

    /** @return Collection<int, CriterionWeight> */
    public function getCriterionWeights(): Collection
    {
        return $this->criterionWeights;
    }

    /** Appelé par le constructeur de CriterionWeight. */
    public function addCriterionWeight(CriterionWeight $criterionWeight): void
    {
        if (!$this->criterionWeights->contains($criterionWeight)) {
            $this->criterionWeights->add($criterionWeight);
        }
    }
}
