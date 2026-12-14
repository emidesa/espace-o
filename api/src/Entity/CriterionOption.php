<?php

namespace App\Entity;

use App\Repository\CriterionOptionRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Réponse possible à un critère (ex. Étroit / Standard / Large), avec son score de 1 à 3.
 */
#[ORM\Entity(repositoryClass: CriterionOptionRepository::class)]
// Un seul score 1, 2 et 3 par critère.
#[ORM\UniqueConstraint(name: 'uniq_criterion_option_score', columns: ['criterion_id', 'score'])]
// Cible de la clé étrangère composite de criterion_answer (l'option choisie appartient au critère).
#[ORM\UniqueConstraint(name: 'uniq_criterion_option_id_criterion', columns: ['id', 'criterion_id'])]
class CriterionOption
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(options: ['unsigned' => true])]
    #[Groups(['subcategory:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Groups(['subcategory:read'])]
    private string $label;

    /** 1 = la moins confortable, 3 = la plus confortable. */
    #[ORM\Column(type: 'smallint', options: ['unsigned' => true])]
    #[Groups(['subcategory:read'])]
    private int $score;

    #[ORM\ManyToOne(inversedBy: 'options')]
    #[ORM\JoinColumn(nullable: false)]
    private Criterion $criterion;

    public function __construct(Criterion $criterion, string $label, int $score)
    {
        $this->criterion = $criterion;
        $this->label = $label;
        $this->score = $score;
        $criterion->addOption($this);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getScore(): int
    {
        return $this->score;
    }

    public function getCriterion(): Criterion
    {
        return $this->criterion;
    }
}
