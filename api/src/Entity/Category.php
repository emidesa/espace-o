<?php

namespace App\Entity;

use App\Repository\CategoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Catégorie de lieux
 */
#[ORM\Entity(repositoryClass: CategoryRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_category_slug', columns: ['slug'])]
class Category
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(options: ['unsigned' => true])]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $label;

    #[ORM\Column(length: 100)]
    private string $slug;

    /** Image affichée quand un lieu n'a pas de photo validée */
    #[ORM\Column(length: 255)]
    private string $illustration;

    /** @var Collection<int, Subcategory> */
    #[ORM\OneToMany(targetEntity: Subcategory::class, mappedBy: 'category')]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $subcategories;

    public function __construct(string $label, string $slug, string $illustration)
    {
        $this->label = $label;
        $this->slug = $slug;
        $this->illustration = $illustration;
        $this->subcategories = new ArrayCollection();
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

    public function getIllustration(): string
    {
        return $this->illustration;
    }

    /** @return Collection<int, Subcategory> */
    public function getSubcategories(): Collection
    {
        return $this->subcategories;
    }

    /** Appelé par le constructeur de Subcategory pour garder les deux côtés synchronisés. */
    public function addSubcategory(Subcategory $subcategory): void
    {
        if (!$this->subcategories->contains($subcategory)) {
            $this->subcategories->add($subcategory);
        }
    }
}
