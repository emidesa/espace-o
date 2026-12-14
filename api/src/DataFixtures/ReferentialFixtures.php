<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Criterion;
use App\Entity\CriterionOption;
use App\Entity\CriterionWeight;
use App\Entity\Subcategory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Référentiel des catégories, sous-catégories, critères, options et poids.
 */
class ReferentialFixtures extends Fixture
{
    /**
     * 13 critères : clé => [libellé, question, [option score 1, option score 2, option score 3]].
     */
    private const CRITERIA = [
        'entrance' => ["Passage à l'entrée", "Comment est le passage à l'entrée (porte, portique, tourniquet) ?", ['Étroit', 'Standard', 'Large']],
        'circulation' => ['Circulation intérieure', "Comment est l'espace pour circuler à l'intérieur ?", ['Étroit', 'Standard', 'Large']],
        'waiting' => ["Espace d'attente", "Comment est l'espace pour patienter (file ou salle d'attente) ?", ['Étroit', 'Standard', 'Large']],
        'seat_availability' => ['Disponibilité des assises', "Trouvez-vous facilement où vous asseoir ?", ['Aucune ou presque', 'Limitée', 'Généralement disponibles']],
        'seat_space' => ["Espace d'assise", 'Comment est la largeur des assises ?', ['Étroit', 'Standard', 'Large']],
        'armrests' => ['Accoudoirs fixes', 'Les assises ont-elles des accoudoirs fixes ?', ['Sur toutes ou presque', 'Quelques assises sans', 'Choix facile sans accoudoirs']],
        'stability' => ['Stabilité du mobilier', 'Le mobilier (chaises, bancs, équipements) est-il stable ?', ['Peu stable', 'Standard', 'Stable et robuste']],
        'tables' => ['Espace entre les tables', "Comment est l'espace entre les tables ?", ['Étroit', 'Standard', 'Large']],
        'counter' => ['Espace au comptoir ou à la caisse', "Comment est l'espace devant le comptoir ou la caisse ?", ['Étroit', 'Standard', 'Large']],
        'cabins' => ['Espace des cabines ou vestiaires', "Comment est l'espace des cabines d'essayage ou des vestiaires ?", ['Étroit', 'Standard', 'Large']],
        'toilets' => ['Espace des sanitaires', "Comment est l'espace des sanitaires ?", ['Étroit', 'Standard', 'Large']],
        'outdoor_ground' => ['Sol du parcours extérieur', 'Comment est le sol du parcours extérieur ?', ['Instable ou irrégulier', 'Variable', 'Stable et régulier']],
        'parking' => ['Places de stationnement', 'Comment sont les places de stationnement ?', ['Étroites', 'Standard', 'Larges']],
    ];

    /**
     * Profils de pondération :
     * clé du profil => [clé du critère => poids].
     */
    private const WEIGHT_PROFILES = [
        'dining' => ['circulation' => 3, 'seat_space' => 3, 'armrests' => 2, 'stability' => 3, 'tables' => 3],
        'fast_food' => ['entrance' => 2, 'circulation' => 3, 'waiting' => 2, 'seat_availability' => 2, 'counter' => 2],
        'grocery' => ['entrance' => 2, 'circulation' => 3, 'waiting' => 1, 'counter' => 2],
        'clothing' => ['entrance' => 2, 'circulation' => 3, 'cabins' => 3, 'seat_space' => 2, 'counter' => 1],
        'mall' => ['entrance' => 2, 'circulation' => 3, 'seat_availability' => 2, 'toilets' => 2, 'parking' => 2],
        'medical' => ['entrance' => 3, 'circulation' => 3, 'waiting' => 3, 'seat_space' => 3, 'armrests' => 2],
        'pharmacy' => ['entrance' => 3, 'circulation' => 3, 'waiting' => 2, 'seat_space' => 2, 'counter' => 3],
        'administration' => ['entrance' => 2, 'circulation' => 2, 'waiting' => 3, 'seat_space' => 2, 'counter' => 2],
        'beauty' => ['entrance' => 2, 'circulation' => 2, 'waiting' => 2, 'seat_space' => 2, 'cabins' => 2],
        'show' => ['entrance' => 2, 'circulation' => 2, 'seat_space' => 3, 'armrests' => 3],
        'museum' => ['entrance' => 2, 'circulation' => 3, 'seat_availability' => 2, 'toilets' => 2],
        'nature' => ['circulation' => 3, 'outdoor_ground' => 3, 'seat_availability' => 2, 'toilets' => 1],
        'sport' => ['entrance' => 2, 'circulation' => 2, 'cabins' => 3, 'stability' => 3, 'toilets' => 2],
        'station' => ['entrance' => 2, 'circulation' => 3, 'waiting' => 2, 'seat_availability' => 2],
        'stop' => ['circulation' => 3, 'waiting' => 2, 'seat_availability' => 1, 'outdoor_ground' => 2],
        'car_park' => ['parking' => 3, 'circulation' => 2, 'outdoor_ground' => 2],
    ];

    /**
     * 8 catégories et 32 sous-catégories :
     * slug => [libellé, [slug de la sous-catégorie => [libellé, profil de pondération]]].
     * Le slug d'une sous-catégorie est unique sur toute la table, d'où « autre-sante », « autre-sport »…
     */
    private const CATEGORIES = [
        'restauration' => ['Restauration', [
            'restaurant' => ['Restaurant', 'dining'],
            'cafe-salon-de-the' => ['Café / salon de thé', 'dining'],
            'bar' => ['Bar', 'dining'],
            'restauration-rapide' => ['Restauration rapide', 'fast_food'],
            'autre-restauration' => ['Autre', 'dining'],
        ]],
        'commerces' => ['Commerces', [
            'supermarche-epicerie' => ['Supermarché / épicerie', 'grocery'],
            'vetements' => ['Vêtements', 'clothing'],
            'centre-commercial' => ['Centre commercial', 'mall'],
            'autre-commerce' => ['Autre commerce', 'grocery'],
        ]],
        'sante' => ['Santé', [
            'pharmacie' => ['Pharmacie', 'pharmacy'],
            'cabinet-medical-dentaire' => ['Cabinet médical / dentaire', 'medical'],
            'hopital-clinique' => ['Hôpital / clinique', 'medical'],
            'autre-sante' => ['Autre', 'medical'],
        ]],
        'administration-services' => ['Administration / services', [
            'mairie-administration' => ['Mairie / administration', 'administration'],
            'poste' => ['Poste', 'administration'],
            'banque-assurance' => ['Banque / assurance', 'administration'],
            'coiffure-beaute' => ['Coiffure / beauté', 'beauty'],
            'autre-administration-services' => ['Autre', 'administration'],
        ]],
        'loisirs-culture' => ['Loisirs / culture', [
            'cinema' => ['Cinéma', 'show'],
            'theatre-salle-de-spectacle' => ['Théâtre / salle de spectacle', 'show'],
            'musee-exposition' => ['Musée / exposition', 'museum'],
            'autre-loisirs-culture' => ['Autre', 'museum'],
        ]],
        'nature-exterieur' => ['Nature / extérieur', [
            'parc-jardin' => ['Parc / jardin', 'nature'],
            'plage' => ['Plage', 'nature'],
            'autre-nature-exterieur' => ['Autre', 'nature'],
        ]],
        'sport' => ['Sport', [
            'salle-de-sport' => ['Salle de sport', 'sport'],
            'piscine' => ['Piscine', 'sport'],
            'autre-sport' => ['Autre', 'sport'],
        ]],
        'transport-stationnement' => ['Transport / stationnement', [
            'gare' => ['Gare', 'station'],
            'station-bus-tram-metro' => ['Station bus / tram / métro', 'stop'],
            'parking' => ['Parking', 'car_park'],
            'autre-transport-stationnement' => ['Autre', 'station'],
        ]],
    ];

    public function load(ObjectManager $manager): void
    {
        $criteria = [];
        foreach (self::CRITERIA as $key => [$label, $question, $optionLabels]) {
            $criterion = new Criterion($label, $question);
            $manager->persist($criterion);

            // Les options sont listées de la moins confortable (score 1) à la plus confortable (score 3).
            foreach ($optionLabels as $index => $optionLabel) {
                $manager->persist(new CriterionOption($criterion, $optionLabel, $index + 1));
            }

            $criteria[$key] = $criterion;
        }

        foreach (self::CATEGORIES as $categorySlug => [$categoryLabel, $subcategories]) {
            $category = new Category($categoryLabel, $categorySlug, sprintf('images/categories/%s.svg', $categorySlug));
            $manager->persist($category);

            foreach ($subcategories as $subcategorySlug => [$subcategoryLabel, $profile]) {
                $subcategory = new Subcategory($category, $subcategoryLabel, $subcategorySlug);
                $manager->persist($subcategory);

                foreach (self::WEIGHT_PROFILES[$profile] as $criterionKey => $weight) {
                    $manager->persist(new CriterionWeight($subcategory, $criteria[$criterionKey], $weight));
                }
            }
        }

        $manager->flush();
    }
}
