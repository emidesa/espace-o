<?php

namespace App\Tests\DataFixtures;

use App\DataFixtures\ReferentialFixtures;
use App\Entity\Category;
use App\Entity\Criterion;
use App\Entity\Subcategory;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Vérifie que le référentiel chargé par les fixtures contient les données attendues.
 *
 * Les valeurs attendues sont recopiées ici indépendamment des fixtures :
 * une erreur de saisie dans ReferentialFixtures fait donc échouer le test.
 */
class ReferentialFixturesTest extends KernelTestCase
{
    /** Critères et options, dans l'ordre des scores 1, 2, 3. */
    private const EXPECTED_CRITERIA = [
        "Passage à l'entrée" => ['Étroit', 'Standard', 'Large'],
        'Circulation intérieure' => ['Étroit', 'Standard', 'Large'],
        "Espace d'attente" => ['Étroit', 'Standard', 'Large'],
        'Disponibilité des assises' => ['Aucune ou presque', 'Limitée', 'Généralement disponibles'],
        "Espace d'assise" => ['Étroit', 'Standard', 'Large'],
        'Accoudoirs fixes' => ['Sur toutes ou presque', 'Quelques assises sans', 'Choix facile sans accoudoirs'],
        'Stabilité du mobilier' => ['Peu stable', 'Standard', 'Stable et robuste'],
        'Espace entre les tables' => ['Étroit', 'Standard', 'Large'],
        'Espace au comptoir ou à la caisse' => ['Étroit', 'Standard', 'Large'],
        'Espace des cabines ou vestiaires' => ['Étroit', 'Standard', 'Large'],
        'Espace des sanitaires' => ['Étroit', 'Standard', 'Large'],
        'Sol du parcours extérieur' => ['Instable ou irrégulier', 'Variable', 'Stable et régulier'],
        'Places de stationnement' => ['Étroites', 'Standard', 'Larges'],
    ];

    /** Catégorie => sous-catégories. */
    private const EXPECTED_CATEGORIES = [
        'Restauration' => ['Restaurant', 'Café / salon de thé', 'Bar', 'Restauration rapide', 'Autre'],
        'Commerces' => ['Supermarché / épicerie', 'Vêtements', 'Centre commercial', 'Autre commerce'],
        'Santé' => ['Pharmacie', 'Cabinet médical / dentaire', 'Hôpital / clinique', 'Autre'],
        'Administration / services' => ['Mairie / administration', 'Poste', 'Banque / assurance', 'Coiffure / beauté', 'Autre'],
        'Loisirs / culture' => ['Cinéma', 'Théâtre / salle de spectacle', 'Musée / exposition', 'Autre'],
        'Nature / extérieur' => ['Parc / jardin', 'Plage', 'Autre'],
        'Sport' => ['Salle de sport', 'Piscine', 'Autre'],
        'Transport / stationnement' => ['Gare', 'Station bus / tram / métro', 'Parking', 'Autre'],
    ];

    private const ENTRANCE = "Passage à l'entrée";
    private const CIRCULATION = 'Circulation intérieure';
    private const WAITING = "Espace d'attente";
    private const SEAT_AVAILABILITY = 'Disponibilité des assises';
    private const SEAT_SPACE = "Espace d'assise";
    private const ARMRESTS = 'Accoudoirs fixes';
    private const STABILITY = 'Stabilité du mobilier';
    private const TABLES = 'Espace entre les tables';
    private const COUNTER = 'Espace au comptoir ou à la caisse';
    private const CABINS = 'Espace des cabines ou vestiaires';
    private const TOILETS = 'Espace des sanitaires';
    private const OUTDOOR_GROUND = 'Sol du parcours extérieur';
    private const PARKING = 'Places de stationnement';

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);

        // Base de test vidée puis rechargée : le test ne dépend pas d'un état précédent.
        (new ORMPurger($this->entityManager))->purge();
        (new ReferentialFixtures())->load($this->entityManager);
        $this->entityManager->clear();
    }

    public function testCategoriesAndSubcategoriesAreLoaded(): void
    {
        $actual = [];
        foreach ($this->entityManager->getRepository(Category::class)->findAll() as $category) {
            $actual[$category->getLabel()] = $category->getSubcategories()
                ->map(static fn (Subcategory $subcategory): string => $subcategory->getLabel())
                ->toArray();
        }

        self::assertCount(8, $actual);
        self::assertSame(32, array_sum(array_map('count', $actual)));
        self::assertEqualsCanonicalizing(self::EXPECTED_CATEGORIES, $actual);
    }

    public function testEachCriterionHasThreeOptionsScoredOneToThree(): void
    {
        $criteria = $this->entityManager->getRepository(Criterion::class)->findAll();
        self::assertCount(13, $criteria);

        foreach ($criteria as $criterion) {
            $options = [];
            foreach ($criterion->getOptions() as $option) {
                $options[$option->getScore()] = $option->getLabel();
            }

            [$score1, $score2, $score3] = self::EXPECTED_CRITERIA[$criterion->getLabel()];
            self::assertSame(
                [1 => $score1, 2 => $score2, 3 => $score3],
                $options,
                sprintf('Options du critère « %s »', $criterion->getLabel()),
            );
        }
    }

    public function testEachSubcategoryHasThreeToFiveCriteria(): void
    {
        foreach ($this->entityManager->getRepository(Subcategory::class)->findAll() as $subcategory) {
            $count = $subcategory->getCriterionWeights()->count();

            self::assertGreaterThanOrEqual(3, $count, $subcategory->getSlug());
            self::assertLessThanOrEqual(5, $count, $subcategory->getSlug());
        }
    }

    public function testWeightsAreLoaded(): void
    {
        foreach ($this->expectedWeights() as $slug => $expected) {
            $subcategory = $this->entityManager->getRepository(Subcategory::class)->findOneBy(['slug' => $slug]);
            self::assertNotNull($subcategory, sprintf('Sous-catégorie « %s » absente', $slug));

            $actual = [];
            foreach ($subcategory->getCriterionWeights() as $criterionWeight) {
                $actual[$criterionWeight->getCriterion()->getLabel()] = $criterionWeight->getWeight();
            }

            self::assertEqualsCanonicalizing($expected, $actual, sprintf('Poids de « %s »', $slug));
        }
    }

    /**
     * Poids attendus, une entrée par sous-catégorie.
     *
     * @return array<string, array<string, int>>
     */
    private function expectedWeights(): array
    {
        $dining = [self::CIRCULATION => 3, self::SEAT_SPACE => 3, self::ARMRESTS => 2, self::STABILITY => 3, self::TABLES => 3];
        $grocery = [self::ENTRANCE => 2, self::CIRCULATION => 3, self::WAITING => 1, self::COUNTER => 2];
        $medical = [self::ENTRANCE => 3, self::CIRCULATION => 3, self::WAITING => 3, self::SEAT_SPACE => 3, self::ARMRESTS => 2];
        $administration = [self::ENTRANCE => 2, self::CIRCULATION => 2, self::WAITING => 3, self::SEAT_SPACE => 2, self::COUNTER => 2];
        $show = [self::ENTRANCE => 2, self::CIRCULATION => 2, self::SEAT_SPACE => 3, self::ARMRESTS => 3];
        $museum = [self::ENTRANCE => 2, self::CIRCULATION => 3, self::SEAT_AVAILABILITY => 2, self::TOILETS => 2];
        $nature = [self::CIRCULATION => 3, self::OUTDOOR_GROUND => 3, self::SEAT_AVAILABILITY => 2, self::TOILETS => 1];
        $sport = [self::ENTRANCE => 2, self::CIRCULATION => 2, self::CABINS => 3, self::STABILITY => 3, self::TOILETS => 2];
        $station = [self::ENTRANCE => 2, self::CIRCULATION => 3, self::WAITING => 2, self::SEAT_AVAILABILITY => 2];

        return [
            'restaurant' => $dining,
            'cafe-salon-de-the' => $dining,
            'bar' => $dining,
            'autre-restauration' => $dining,
            'restauration-rapide' => [self::ENTRANCE => 2, self::CIRCULATION => 3, self::WAITING => 2, self::SEAT_AVAILABILITY => 2, self::COUNTER => 2],
            'supermarche-epicerie' => $grocery,
            'autre-commerce' => $grocery,
            'vetements' => [self::ENTRANCE => 2, self::CIRCULATION => 3, self::CABINS => 3, self::SEAT_SPACE => 2, self::COUNTER => 1],
            'centre-commercial' => [self::ENTRANCE => 2, self::CIRCULATION => 3, self::SEAT_AVAILABILITY => 2, self::TOILETS => 2, self::PARKING => 2],
            'cabinet-medical-dentaire' => $medical,
            'hopital-clinique' => $medical,
            'autre-sante' => $medical,
            'pharmacie' => [self::ENTRANCE => 3, self::CIRCULATION => 3, self::WAITING => 2, self::SEAT_SPACE => 2, self::COUNTER => 3],
            'mairie-administration' => $administration,
            'poste' => $administration,
            'banque-assurance' => $administration,
            'autre-administration-services' => $administration,
            'coiffure-beaute' => [self::ENTRANCE => 2, self::CIRCULATION => 2, self::WAITING => 2, self::SEAT_SPACE => 2, self::CABINS => 2],
            'cinema' => $show,
            'theatre-salle-de-spectacle' => $show,
            'musee-exposition' => $museum,
            'autre-loisirs-culture' => $museum,
            'parc-jardin' => $nature,
            'plage' => $nature,
            'autre-nature-exterieur' => $nature,
            'salle-de-sport' => $sport,
            'piscine' => $sport,
            'autre-sport' => $sport,
            'gare' => $station,
            'autre-transport-stationnement' => $station,
            'station-bus-tram-metro' => [self::CIRCULATION => 3, self::WAITING => 2, self::SEAT_AVAILABILITY => 1, self::OUTDOOR_GROUND => 2],
            'parking' => [self::PARKING => 3, self::CIRCULATION => 2, self::OUTDOOR_GROUND => 2],
        ];
    }
}
