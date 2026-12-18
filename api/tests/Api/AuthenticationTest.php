<?php

namespace App\Tests\Api;

use ApiPlatform\Test\ApiTestCase;
use App\Entity\User;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Connexion (POST /api/login), route protégée (GET /api/me) et CORS.
 */
class AuthenticationTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);

        (new ORMPurger($this->entityManager))->purge();
        $this->createUser();
    }

    public function testValidCredentialsReturnAToken(): void
    {
        $response = $this->login('sophie@exemple.fr', 'motdepasse123');

        self::assertResponseIsSuccessful();
        self::assertArrayHasKey('token', $response->toArray());
    }

    public function testWrongPasswordIsRefused(): void
    {
        $this->login('sophie@exemple.fr', 'mauvais-mot-de-passe');

        self::assertResponseStatusCodeSame(401);
    }

    public function testBlockedAccountCannotLogIn(): void
    {
        $this->entityManager->getConnection()->executeStatement('UPDATE `user` SET is_blocked = 1');

        $this->login('sophie@exemple.fr', 'motdepasse123');

        self::assertResponseStatusCodeSame(401);
    }

    public function testProtectedRouteWithoutTokenIsRefused(): void
    {
        static::createClient()->request('GET', '/api/me');

        self::assertResponseStatusCodeSame(401);
    }

    public function testProtectedRouteWithInvalidTokenIsRefused(): void
    {
        static::createClient()->request('GET', '/api/me', ['auth_bearer' => 'jeton-invalide']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testProtectedRouteWithValidTokenReturnsTheConnectedUser(): void
    {
        $token = $this->login('sophie@exemple.fr', 'motdepasse123')->toArray()['token'];

        static::createClient()->request('GET', '/api/me', ['auth_bearer' => $token]);

        self::assertResponseIsSuccessful();
        self::assertJsonContains(['pseudo' => 'sophie', 'email' => 'sophie@exemple.fr']);
    }

    public function testCorsAllowsTheWebApplication(): void
    {
        $this->preflight('http://localhost:5173');

        self::assertResponseHeaderSame('access-control-allow-origin', 'http://localhost:5173');
    }

    public function testCorsRefusesAnotherOrigin(): void
    {
        $this->preflight('http://site-inconnu.fr');

        self::assertResponseNotHasHeader('access-control-allow-origin');
    }

    private function createUser(): void
    {
        $user = new User();
        $user->setPseudo('sophie');
        $user->setEmail('sophie@exemple.fr');
        $user->setComfortLevel(2);
        $user->setCguAcceptedAt(new \DateTimeImmutable());
        $hasher = self::getContainer()->get('security.user_password_hasher');
        $user->setPassword($hasher->hashPassword($user, 'motdepasse123'));

        $this->entityManager->persist($user);
        $this->entityManager->flush();
    }

    private function login(string $email, string $password): \Symfony\Contracts\HttpClient\ResponseInterface
    {
        return static::createClient()->request('POST', '/api/login', [
            'json' => ['email' => $email, 'password' => $password],
        ]);
    }

    /** Requête que le navigateur envoie avant un appel venant d'un autre site */
    private function preflight(string $origin): void
    {
        static::createClient()->request('OPTIONS', '/api/login', [
            'headers' => ['Origin' => $origin, 'Access-Control-Request-Method' => 'POST'],
        ]);
    }
}
