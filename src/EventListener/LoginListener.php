<?php

namespace App\EventListener;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Compte les échecs de connexion :
 * - à chaque échec on ajoute 1 et on prévient l'utilisateur
 * - au 3e échec le compte est bloqué
 * - une connexion réussie remet le compteur à 0
 */
class LoginListener
{
    private const MAX_ATTEMPTS = 3;

    public function __construct(
        private UserRepository $userRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    #[AsEventListener(event: LoginFailureEvent::class)]
    public function onLoginFailure(LoginFailureEvent $event): void
    {
        $request = $event->getRequest();

        // On retrouve l'utilisateur grâce à l'e-mail tapé dans le formulaire
        $email = trim((string) $request->request->get('_username'));
        $user = $this->userRepository->findOneBy(['email' => $email]);

        if ($user === null) {
            return; // e-mail inconnu : rien à compter
        }

        $flashBag = $request->getSession()->getFlashBag();

        // Compte déjà bloqué
        if ($user->isBlocked()) {
            $flashBag->add('warning', 'Votre compte est bloqué. Contactez un administrateur pour le débloquer.');
            return;
        }

        // On ajoute un échec
        $user->setFailedAttempts($user->getFailedAttempts() + 1);
        $remaining = self::MAX_ATTEMPTS - $user->getFailedAttempts();

        if ($remaining <= 0) {
            $user->setBlocked(true);
            $flashBag->add('warning', 'Trop d\'échecs : votre compte est maintenant bloqué.');
        } elseif ($remaining === 1) {
            $flashBag->add('warning', 'Mot de passe incorrect. Attention : dernière tentative avant le blocage du compte !');
        } else {
            $flashBag->add('warning', 'Mot de passe incorrect. Il vous reste ' . $remaining . ' tentatives avant le blocage du compte.');
        }

        $this->entityManager->flush();
    }

    #[AsEventListener(event: LoginSuccessEvent::class)]
    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();

        // Connexion réussie : on remet le compteur d'échecs à zéro
        if ($user instanceof User && $user->getFailedAttempts() > 0) {
            $user->setFailedAttempts(0);
            $this->entityManager->flush();
        }
    }
}
