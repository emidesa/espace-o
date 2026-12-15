<?php

namespace App\Tests\Api;

use ApiPlatform\Test\ApiTestCase;
use App\Entity\User;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;

/**
 * POST /api/users : inscription d'un visiteur.
 */
class UserRegistrationTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);

        (new ORMPurger($this->entityManager))->purge();
    }

    public function testValidRegistrationCreatesTheAccount(): void
    {
        $response = $this->register($this->validData());

        self::assertResponseStatusCodeSame(201);

        // La réponse ne contient jamais le mot de passe.
        $data = $response->toArray();
        self::assertArrayNotHasKey('password', $data);
        self::assertArrayNotHasKey('plainPassword', $data);

        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'sophie@exemple.fr']);
        self::assertNotNull($user);
        self::assertSame(['ROLE_USER'], $user->getRoles());
        self::assertFalse($user->isVerified());
        self::assertNotNull($user->getCguAcceptedAt());

        // Le mot de passe est haché : différent du texte saisi, et vérifiable par le hasher.
        self::assertNotSame('motdepasse123', $user->getPassword());
        $hasher = self::getContainer()->get('security.user_password_hasher');
        self::assertTrue($hasher->isPasswordValid($user, 'motdepasse123'));
    }

    public function testPseudoAlreadyUsedIsRefused(): void
    {
        $this->register($this->validData());
        $this->register(['email' => 'autre@exemple.fr'] + $this->validData());

        $this->assertViolationOn('pseudo');
    }

    public function testEmailAlreadyUsedIsRefused(): void
    {
        $this->register($this->validData());
        $this->register(['pseudo' => 'autre'] + $this->validData());

        $this->assertViolationOn('email');
    }

    public function testPasswordShorterThan12CharactersIsRefused(): void
    {
        $this->register(['plainPassword' => 'court'] + $this->validData());

        $this->assertViolationOn('plainPassword');
    }

    public function testComfortLevelIsRequired(): void
    {
        $data = $this->validData();
        unset($data['comfortLevel']);
        $this->register($data);

        $this->assertViolationOn('comfortLevel');
    }

    public function testAgeMustBeConfirmed(): void
    {
        $this->register(['ageConfirmed' => false] + $this->validData());

        $this->assertViolationOn('ageConfirmed');
    }

    public function testCguMustBeAccepted(): void
    {
        $this->register(['cguAccepted' => false] + $this->validData());

        $this->assertViolationOn('cguAccepted');
    }

    /** @return array<string, mixed> */
    private function validData(): array
    {
        return [
            'pseudo' => 'sophie',
            'email' => 'sophie@exemple.fr',
            'plainPassword' => 'motdepasse123',
            'comfortLevel' => 2,
            'ageConfirmed' => true,
            'cguAccepted' => true,
        ];
    }

    /** @param array<string, mixed> $data */
    private function register(array $data): \Symfony\Contracts\HttpClient\ResponseInterface
    {
        return static::createClient()->request('POST', '/api/users', [
            'headers' => ['Content-Type' => 'application/ld+json'],
            'json' => $data,
        ]);
    }

    /** Vérifie que la dernière réponse est une erreur 422 sur le champ donné. */
    private function assertViolationOn(string $field): void
    {
        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains(['violations' => [['propertyPath' => $field]]]);
    }
}
