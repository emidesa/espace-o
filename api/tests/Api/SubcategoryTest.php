<?php

namespace App\Tests\Api;

use ApiPlatform\Test\ApiTestCase;
use App\DataFixtures\ReferentialFixtures;
use App\Entity\Subcategory;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;

/**
 * GET /api/subcategories/{id} : une sous-catégorie et ses critères applicables.
 */
class SubcategoryTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);

        (new ORMPurger($this->entityManager))->purge();
        (new ReferentialFixtures())->load($this->entityManager);
    }

    public function testReturnsOnlyTheCriteriaOfTheSubcategory(): void
    {
        $response = static::createClient()->request('GET', $this->iri('parking'));

        self::assertResponseIsSuccessful();
        $data = $response->toArray();

        self::assertSame('Parking', $data['label']);

        // Parking a exactement trois critères, du plus important au moins important.
        self::assertSame(
            [
                ['Places de stationnement', 3],
                ['Circulation intérieure', 2],
                ['Sol du parcours extérieur', 2],
            ],
            array_map(
                static fn (array $criterion): array => [$criterion['criterion']['label'], $criterion['weight']],
                $data['criteria'],
            ),
        );
    }

    public function testEachCriterionComesWithItsThreeOptions(): void
    {
        $data = static::createClient()->request('GET', $this->iri('restaurant'))->toArray();

        self::assertCount(5, $data['criteria']);
        foreach ($data['criteria'] as $criterion) {
            self::assertNotEmpty($criterion['criterion']['question']);
            self::assertSame([1, 2, 3], array_column($criterion['criterion']['options'], 'score'));
        }
    }

    public function testUnknownSubcategoryReturns404(): void
    {
        static::createClient()->request('GET', '/api/subcategories/999999');

        self::assertResponseStatusCodeSame(404);
    }

    public function testReferentialIsReadOnly(): void
    {
        static::createClient()->request('DELETE', $this->iri('parking'));

        self::assertResponseStatusCodeSame(405);
    }

    private function iri(string $slug): string
    {
        $subcategory = $this->entityManager->getRepository(Subcategory::class)->findOneBy(['slug' => $slug]);

        return sprintf('/api/subcategories/%d', $subcategory->getId());
    }
}
