<?php

namespace App\Controller;

use App\Entity\Photo;
use App\Repository\PhotoRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class AccountController extends AbstractController
{
    // Taille maximale d'une photo : 5 Mo (en octets)
    private const MAX_SIZE = 5 * 1024 * 1024;

    /**
     * Espace de l'utilisateur connecté : toutes ses photos dans un damier.
     * Un visiteur non connecté est renvoyé vers la page de connexion.
     */
    #[Route('/mon-compte', name: 'app_account')]
    #[IsGranted('ROLE_USER')]
    public function index(PhotoRepository $photoRepository): Response
    {
        return $this->showAccount($photoRepository);
    }

    /**
     * Reçoit le formulaire d'ajout de photo (boîte de dialogue).
     * Si la photo est correcte on l'enregistre, sinon on réaffiche le formulaire avec l'erreur.
     */
    #[Route('/mon-compte/ajouter', name: 'app_photo_add', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function add(
        Request $request,
        PhotoRepository $photoRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $file = $request->files->get('photo');
        $error = null;
        $type = null;

        // Vérifications faites par le serveur
        if (!$this->isCsrfTokenValid('add_photo', (string) $request->request->get('_token'))) {
            $error = 'Le formulaire a expiré, veuillez réessayer.';
        } elseif ($file === null) {
            $error = 'Aucun fichier reçu. Choisissez une photo (5 Mo maximum).';
        } elseif ($file->getError() === UPLOAD_ERR_INI_SIZE || $file->getError() === UPLOAD_ERR_FORM_SIZE) {
            // PHP a refusé le fichier car il est trop gros
            $error = 'La photo dépasse 5 Mo.';
        } elseif (!$file->isValid()) {
            $error = "Le fichier n'a pas pu être envoyé, veuillez réessayer.";
        } elseif ($file->getSize() > self::MAX_SIZE) {
            $error = 'La photo dépasse 5 Mo.';
        } else {
            // On regarde le contenu du fichier (et pas seulement son nom) pour savoir si c'est une vraie image
            $imageInfo = @getimagesize($file->getPathname());
            $type = $imageInfo[2] ?? null;

            if ($type !== IMAGETYPE_JPEG && $type !== IMAGETYPE_PNG) {
                $error = 'Le fichier doit être une image JPEG ou PNG.';
            }
        }

        // Erreur : on revient sur le formulaire avec le message
        if ($error !== null) {
            return $this->showAccount($photoRepository, $error);
        }

        // Tout est bon : on enregistre le fichier avec un nom unique
        $extension = ($type === IMAGETYPE_PNG) ? 'png' : 'jpg';
        $filename = bin2hex(random_bytes(8)) . '.' . $extension;
        $size = $file->getSize();

        $file->move($this->getParameter('kernel.project_dir') . '/public/uploads/photos', $filename);

        // Puis on enregistre la photo en base de données
        $photo = new Photo();
        $photo->setFilename($filename);
        $photo->setSize($size);
        $photo->setUser($this->getUser());

        $entityManager->persist($photo);
        $entityManager->flush();

        $this->addFlash('success', 'La photo a été ajoutée.');

        return $this->redirectToRoute('app_account');
    }

    /**
     * Affiche la page "Mon compte" (utilisé par index() et par add() en cas d'erreur).
     */
    private function showAccount(PhotoRepository $photoRepository, ?string $uploadError = null): Response
    {
        // Les photos de l'utilisateur, de la plus ancienne à la plus récente
        $photos = $photoRepository->findBy(
            ['user' => $this->getUser()],
            ['createdAt' => 'ASC']
        );

        return $this->render('account/index.html.twig', [
            'photos' => $photos,
            'upload_error' => $uploadError,
        ]);
    }
}
