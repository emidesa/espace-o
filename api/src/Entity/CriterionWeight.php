<?php

namespace App\Entity;

use App\Repository\CriterionWeightRepository;
use ApiPlatform\Metadata\ApiProperty;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Association WEIGHS du MCD : un critère s'applique à une sous-catégorie avec un poids
 * (3 = déterminant, 2 = important, 1 = secondaire). Utilisé par le calcul du niveau.
 */
#[ORM\Entity(repositoryClass: CriterionWeightRepository::class)]
class CriterionWeight
{
    #[ORM\Id]
    #[ORM\ManyToOne(inversedBy: 'criterionWeights')]
    #[ORM\JoinColumn(nullable: false)]
    private Subcategory $subcategory;

    #[ORM\Id]
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['subcategory:read'])]
    // Objet imbriqué sans URI propre : pas d'@id généré.
    #[ApiProperty(genId: false)]
    private Criterion $criterion;

    #[ORM\Column(type: 'smallint', options: ['unsigned' => true])]
    #[Groups(['subcategory:read'])]
    private int $weight;

    public function __construct(Subcategory $subcategory, Criterion $criterion, int $weight)
    {
        $this->subcategory = $subcategory;
        $this->criterion = $criterion;
        $this->weight = $weight;
        $subcategory->addCriterionWeight($this);
    }

    public function getSubcategory(): Subcategory
    {
        return $this->subcategory;
    }

    public function getCriterion(): Criterion
    {
        return $this->criterion;
    }

    public function getWeight(): int
    {
        return $this->weight;
    }
}
