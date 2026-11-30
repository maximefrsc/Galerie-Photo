<?php

namespace App\Controller;

use App\Repository\PhotoRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class AccountController extends AbstractController
{
    /**
     * Espace de l'utilisateur connecté : toutes ses photos dans un damier.
     * Un visiteur non connecté est renvoyé vers la page de connexion.
     */
    #[Route('/mon-compte', name: 'app_account')]
    #[IsGranted('ROLE_USER')]
    public function index(PhotoRepository $photoRepository): Response
    {
        // Les photos de l'utilisateur, de la plus ancienne à la plus récente
        $photos = $photoRepository->findBy(
            ['user' => $this->getUser()],
            ['createdAt' => 'ASC']
        );

        return $this->render('account/index.html.twig', [
            'photos' => $photos,
        ]);
    }
}
