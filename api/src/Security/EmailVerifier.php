<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

/**
 * Envoie l'email contenant le lien de vérification.
 */
class EmailVerifier
{
    public function __construct(
        private VerifyEmailHelperInterface $verifyEmailHelper,
        private MailerInterface $mailer,
        #[Autowire(env: 'FRONT_URL')]
        private string $frontUrl,
        #[Autowire(env: 'MAILER_FROM')]
        private string $sender,
    ) {
    }

    public function sendVerificationEmail(User $user): void
    {
        // Lien signé vers la route de l'API, valable 24 h (voir symfonycasts_verify_email.yaml)
        $signature = $this->verifyEmailHelper->generateSignature(
            'api_verify_email',
            (string) $user->getId(),
            (string) $user->getEmail(),
            ['id' => $user->getId()],
        );

        // L'utilisateur clique sur une page du front, qui transmet les mêmes paramètres à l'API.
        $query = (string) parse_url($signature->getSignedUrl(), PHP_URL_QUERY);
        $link = $this->frontUrl.'/verifier-email?'.$query;

        $email = (new TemplatedEmail())
            ->from($this->sender)
            ->to((string) $user->getEmail())
            ->subject('Confirme ton adresse email')
            ->htmlTemplate('emails/verify_email.html.twig')
            ->context(['pseudo' => $user->getPseudo(), 'link' => $link]);

        $this->mailer->send($email);
    }
}
