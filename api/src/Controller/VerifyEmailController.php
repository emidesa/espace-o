<?php

namespace App\Controller;

use App\Repository\UserRepository;
use App\Security\EmailVerifier;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Routing\Attribute\Route;
use SymfonyCasts\Bundle\VerifyEmail\Exception\ExpiredSignatureException;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

/**
 * Vérification de l'adresse email : validation du lien et envoi d'un nouveau lien.
 */
class VerifyEmailController
{
    public function __construct(
        private UserRepository $userRepository,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
    ) {
    }

    /** Appelé par la page /verifier-email du front, avec les paramètres du lien reçu par email. */
    #[Route('/api/verify-email', name: 'api_verify_email', methods: ['GET'])]
    public function verify(Request $request, VerifyEmailHelperInterface $verifyEmailHelper): JsonResponse
    {
        $user = $this->userRepository->find($request->query->getInt('id'));
        if ($user === null) {
            return $this->error("Ce lien n'est pas valide.");
        }

        // La signature est vérifiée en premier : sans lien authentique, on ne dit rien de l'état du compte.
        try {
            $verifyEmailHelper->validateEmailConfirmationFromRequest($request, (string) $user->getId(), (string) $user->getEmail());
        } catch (ExpiredSignatureException) {
            return $this->error('Ce lien a expiré.');
        } catch (VerifyEmailExceptionInterface) {
            return $this->error("Ce lien n'est pas valide.");
        }

        // Le lien ne sert qu'une fois : un compte déjà vérifié ne peut pas le réutiliser.
        if ($user->isVerified()) {
            return $this->error('Ce lien a déjà été utilisé.');
        }

        $user->markAsVerified();
        $this->entityManager->flush();

        return new JsonResponse(['message' => 'Ton adresse email est vérifiée.']);
    }

    /** Envoie un nouveau lien. La réponse est la même que l'email existe ou non. */
    #[Route('/api/verify-email/resend', name: 'api_verify_email_resend', methods: ['POST'])]
    public function resend(Request $request, EmailVerifier $emailVerifier): JsonResponse
    {
        // json_decode renvoie null si le corps n'est pas du JSON valide
        $email = json_decode($request->getContent(), true)['email'] ?? null;
        if (!is_string($email)) {
            return $this->error("L'email est obligatoire.");
        }

        $user = $this->userRepository->findOneBy(['email' => $email]);

        if ($user !== null && !$user->isVerified()) {
            try {
                $emailVerifier->sendVerificationEmail($user);
            } catch (TransportExceptionInterface $exception) {
                // Même réponse qu'en cas de succès : une erreur révélerait que le compte existe.
                $this->logger->error("Échec de l'envoi de l'email de vérification", ['exception' => $exception]);
            }
        }

        return new JsonResponse(
            ['message' => 'Si un compte non vérifié existe pour cet email, un nouveau lien vient d\'être envoyé.'],
            202,
        );
    }

    private function error(string $message): JsonResponse
    {
        return new JsonResponse(['message' => $message], 400);
    }
}
