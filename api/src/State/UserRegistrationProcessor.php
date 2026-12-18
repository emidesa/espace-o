<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\User;
use App\Security\EmailVerifier;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Inscription : appelé par API Platform après la validation, juste avant l'enregistrement.
 *
 * @implements ProcessorInterface<User, User>
 */
class UserRegistrationProcessor implements ProcessorInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.persist_processor')]
        private ProcessorInterface $persistProcessor,
        private UserPasswordHasherInterface $passwordHasher,
        private EmailVerifier $emailVerifier,
        private LoggerInterface $logger,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): User
    {
        /** @var User $data */
        $data->setPassword($this->passwordHasher->hashPassword($data, $data->getPlainPassword()));
        $data->eraseCredentials();
        $data->setCguAcceptedAt(new \DateTimeImmutable());

        $user = $this->persistProcessor->process($data, $operation, $uriVariables, $context);

        // Après l'enregistrement : l'id existe, il fait partie du lien signé.
        // Si l'envoi échoue, le compte reste créé : l'utilisateur pourra demander un nouveau lien.
        try {
            $this->emailVerifier->sendVerificationEmail($user);
        } catch (TransportExceptionInterface $exception) {
            $this->logger->error("Échec de l'envoi de l'email de vérification", ['exception' => $exception]);
        }

        return $user;
    }
}
