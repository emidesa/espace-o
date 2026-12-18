<?php

namespace App\Tests\Api;

use ApiPlatform\Test\ApiTestCase;
use App\Entity\User;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use SymfonyCasts\Bundle\VerifyEmail\Generator\VerifyEmailTokenGenerator;
use SymfonyCasts\Bundle\VerifyEmail\Util\VerifyEmailQueryUtility;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelper;

/**
 * Vérification de l'adresse email : envoi du lien, validation, nouveau lien.
 */
class EmailVerificationTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);

        (new ORMPurger($this->entityManager))->purge();
    }

    public function testRegistrationSendsAVerificationLink(): void
    {
        $this->register();

        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertEmailAddressContains($email, 'To', 'sophie@exemple.fr');
        self::assertStringContainsString('http://localhost:5173/verifier-email?', $this->linkFrom($email));
    }

    public function testLinkIsValidFor24Hours(): void
    {
        $this->register();

        parse_str((string) parse_url($this->linkFrom(self::getMailerMessage()), PHP_URL_QUERY), $params);

        // Date d'expiration du lien : 24 h après l'envoi (à quelques secondes près)
        self::assertEqualsWithDelta(time() + 86400, (int) $params['expires'], 10);
    }

    public function testRegistrationSucceedsEvenIfTheEmailCannotBeSent(): void
    {
        $client = static::createClient();
        $client->disableReboot();

        // Faux service d'envoi qui échoue toujours
        $failingMailer = $this->createStub(MailerInterface::class);
        $failingMailer->method('send')->willThrowException(new TransportException('Serveur SMTP indisponible'));
        self::getContainer()->set(MailerInterface::class, $failingMailer);

        $client->request('POST', '/api/users', [
            'headers' => ['Content-Type' => 'application/ld+json'],
            'json' => $this->registrationData(),
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertNotNull($this->findUser());
    }

    public function testValidLinkMarksTheEmailAsVerified(): void
    {
        $this->register();

        // On lit l'email avant de créer un nouveau client : un nouveau client oublie les emails envoyés.
        $url = $this->apiUrlFrom($this->linkFrom(self::getMailerMessage()));
        $response = static::createClient()->request('GET', $url);

        self::assertResponseIsSuccessful();
        self::assertTrue($this->findUser()->isVerified());
        self::assertStringContainsString('vérifiée', $response->toArray()['message']);
    }

    public function testLinkCanOnlyBeUsedOnce(): void
    {
        $this->register();
        $url = $this->apiUrlFrom($this->linkFrom(self::getMailerMessage()));

        static::createClient()->request('GET', $url);
        $response = static::createClient()->request('GET', $url);

        self::assertResponseStatusCodeSame(400);
        self::assertSame('Ce lien a déjà été utilisé.', $response->toArray(false)['message']);
    }

    public function testModifiedLinkIsRefused(): void
    {
        $this->register();
        $url = $this->apiUrlFrom($this->linkFrom(self::getMailerMessage()));

        $response = static::createClient()->request('GET', str_replace('token=', 'token=x', $url));

        self::assertResponseStatusCodeSame(400);
        self::assertSame("Ce lien n'est pas valide.", $response->toArray(false)['message']);
        self::assertFalse($this->findUser()->isVerified());
    }

    public function testLinkOfAnotherUserIsRefused(): void
    {
        $this->register();
        $url = $this->apiUrlFrom($this->linkFrom(self::getMailerMessage()));
        $otherId = $this->findUser()->getId() + 1;

        // Lien authentique, mais avec l'id d'un autre compte : la signature ne correspond plus.
        $response = static::createClient()->request('GET', preg_replace('/id=\d+/', 'id='.$otherId, $url));

        self::assertResponseStatusCodeSame(400);
        self::assertSame("Ce lien n'est pas valide.", $response->toArray(false)['message']);
    }

    public function testLinkWithoutParametersIsRefused(): void
    {
        $response = static::createClient()->request('GET', '/api/verify-email');

        self::assertResponseStatusCodeSame(400);
        self::assertSame("Ce lien n'est pas valide.", $response->toArray(false)['message']);
    }

    public function testExpiredLinkIsRefused(): void
    {
        $this->register();
        $user = $this->findUser();

        // Même fabrication que le bundle, mais avec une durée de vie négative : le lien est déjà expiré.
        $secret = self::getContainer()->getParameter('kernel.secret');
        $helper = new VerifyEmailHelper(
            self::getContainer()->get('router'),
            new UriSigner($secret, 'signature'),
            new VerifyEmailQueryUtility(),
            new VerifyEmailTokenGenerator($secret),
            -60,
            true,
        );
        $signedUrl = $helper->generateSignature('api_verify_email', (string) $user->getId(), (string) $user->getEmail(), ['id' => $user->getId()])->getSignedUrl();

        $response = static::createClient()->request('GET', $this->apiUrlFrom($signedUrl));

        self::assertResponseStatusCodeSame(400);
        self::assertSame('Ce lien a expiré.', $response->toArray(false)['message']);
    }

    public function testResendSendsANewLinkToAnUnverifiedAccount(): void
    {
        $this->register();

        static::createClient()->request('POST', '/api/verify-email/resend', ['json' => ['email' => 'sophie@exemple.fr']]);

        self::assertResponseStatusCodeSame(202);
        self::assertEmailCount(1);
    }

    public function testTheNewLinkWorks(): void
    {
        $this->register();
        static::createClient()->request('POST', '/api/verify-email/resend', ['json' => ['email' => 'sophie@exemple.fr']]);
        $url = $this->apiUrlFrom($this->linkFrom(self::getMailerMessage()));

        static::createClient()->request('GET', $url);

        self::assertResponseIsSuccessful();
        self::assertTrue($this->findUser()->isVerified());
    }

    public function testResendGivesTheSameAnswerForAnUnknownEmail(): void
    {
        $response = static::createClient()->request('POST', '/api/verify-email/resend', ['json' => ['email' => 'inconnu@exemple.fr']]);

        // Même code et même message : on ne révèle pas si l'email est inscrit.
        self::assertResponseStatusCodeSame(202);
        self::assertStringContainsString('Si un compte non vérifié existe', $response->toArray()['message']);
        self::assertEmailCount(0);
    }

    public function testResendSendsNothingToAVerifiedAccount(): void
    {
        $this->register();
        $url = $this->apiUrlFrom($this->linkFrom(self::getMailerMessage()));
        static::createClient()->request('GET', $url);

        $response = static::createClient()->request('POST', '/api/verify-email/resend', ['json' => ['email' => 'sophie@exemple.fr']]);

        // Même réponse que pour un compte non vérifié, mais aucun email envoyé
        self::assertResponseStatusCodeSame(202);
        self::assertStringContainsString('Si un compte non vérifié existe', $response->toArray()['message']);
        self::assertEmailCount(0);
    }

    public function testResendWithoutEmailIsRefused(): void
    {
        static::createClient()->request('POST', '/api/verify-email/resend', ['body' => 'pas du json']);

        self::assertResponseStatusCodeSame(400);
    }

    public function testVerifiedRoleOnlyWhenTheEmailIsVerified(): void
    {
        $user = new User();
        self::assertNotContains('ROLE_VERIFIED', $user->getRoles());

        $user->markAsVerified();
        self::assertSame(['ROLE_USER', 'ROLE_VERIFIED'], $user->getRoles());
    }

    private function register(): void
    {
        static::createClient()->request('POST', '/api/users', [
            'headers' => ['Content-Type' => 'application/ld+json'],
            'json' => $this->registrationData(),
        ]);
        self::assertResponseStatusCodeSame(201);
    }

    /** @return array<string, mixed> */
    private function registrationData(): array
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

    private function findUser(): User
    {
        $this->entityManager->clear();

        return $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'sophie@exemple.fr']);
    }

    /** Lien du bouton de l'email (vers la page du front) */
    private function linkFrom(Email $email): string
    {
        preg_match('/href="([^"]+)"/', (string) $email->getHtmlBody(), $matches);

        return html_entity_decode($matches[1]);
    }

    /** Ce que fait la page du front : elle transmet les paramètres du lien à l'API. */
    private function apiUrlFrom(string $link): string
    {
        return '/api/verify-email?'.parse_url($link, PHP_URL_QUERY);
    }
}
