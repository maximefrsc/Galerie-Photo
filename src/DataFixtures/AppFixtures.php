<?php

namespace App\DataFixtures;

use App\Entity\Photo;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de test : 4 utilisateurs.
 * - alice a 14 photos (pour tester le défilement horizontal du damier), 3 sont publiées
 * - bob et chloe ont 3 photos publiées
 * - david a 3 photos non publiées
 * Mot de passe de tous les comptes : "password"
 */
class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $pseudos = ['alice', 'bob', 'chloe', 'david'];
        $photoNumber = 1;
        $folder = __DIR__ . '/../../public/uploads/photos/';

        foreach ($pseudos as $pseudo) {
            $user = new User();
            $user->setEmail($pseudo . '@test.fr');
            $user->setPseudo($pseudo);
            $user->setAge(25);
            $user->setPassword($this->hasher->hashPassword($user, 'password'));
            $manager->persist($user);

            $count = ($pseudo === 'alice') ? 14 : 3;

            for ($i = 1; $i <= $count; $i++) {
                // On réutilise les 12 images de remplacement
                $filename = 'photo' . (($photoNumber - 1) % 12 + 1) . '.svg';

                // Publiée seulement si l'un des 3 premiers numéros (et pas pour david)
                $position = ($pseudo === 'david' || $i > 3) ? null : $i;

                $photo = new Photo();
                $photo->setFilename($filename);
                $photo->setPosition($position);
                $photo->setSize(filesize($folder . $filename));
                $photo->setCreatedAt(new \DateTimeImmutable('-' . $photoNumber . ' hours'));
                $photo->setUser($user);
                $manager->persist($photo);

                $photoNumber++;
            }
        }

        $manager->flush();
    }
}
