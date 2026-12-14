<?php

namespace App\Entity;

use App\Repository\CriterionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use ApiPlatform\Metadata\ApiProperty;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Critère de confort
 */
#[ORM\Entity(repositoryClass: CriterionRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_criterion_label', columns: ['label'])]
class Criterion
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(options: ['unsigned' => true])]
    #[Groups(['subcategory:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Groups(['subcategory:read'])]
    private string $label;

    /** Question affichée dans le formulaire d'avis. */
    #[ORM\Column(length: 255)]
    #[Groups(['subcategory:read'])]
    private string $question;

    /** @var Collection<int, CriterionOption> */
    #[ORM\OneToMany(targetEntity: CriterionOption::class, mappedBy: 'criterion')]
    #[ORM\OrderBy(['score' => 'ASC'])]
    #[Groups(['subcategory:read'])]
    // Objet imbriqué sans URI propre : pas d'@id généré.
    #[ApiProperty(genId: false)]
    private Collection $options;

    public function __construct(string $label, string $question)
    {
        $this->label = $label;
        $this->question = $question;
        $this->options = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getQuestion(): string
    {
        return $this->question;
    }

    /** @return Collection<int, CriterionOption> */
    public function getOptions(): Collection
    {
        return $this->options;
    }

    /** Appelé par le constructeur de CriterionOption. */
    public function addOption(CriterionOption $option): void
    {
        if (!$this->options->contains($option)) {
            $this->options->add($option);
        }
    }
}
