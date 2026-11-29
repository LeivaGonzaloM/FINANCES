<?php

namespace App\Controller;

use App\Entity\Persona;
use App\Entity\User;
use App\Form\RegistrationStep2Type;
use App\Service\ProfilePhotoStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class ProfileController extends AbstractController
{
    public function __construct(
        private readonly ProfilePhotoStorage $photos,
    ) {
    }

    #[Route('/perfil', name: 'app_profile', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function edit(Request $request, EntityManagerInterface $entityManager): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $persona = $user->getPersona();

        if (null === $persona) {
            $persona = new Persona();
            $persona->setUser($user);
            $user->setPersona($persona);
        }

        $form = $this->createForm(RegistrationStep2Type::class, $persona);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $persona->setFotoPerfil($this->photos->upload(
                $form->get('fotoPerfilArchivo')->getData(),
                $persona->getFotoPerfil(),
                sprintf('user-%d', $user->getId() ?? 0),
            ));

            $entityManager->persist($persona);
            $entityManager->flush();

            $this->addFlash('success', 'Tus datos personales se actualizaron correctamente.');

            return $this->redirectToRoute('app_profile');
        }

        return $this->render('app/profile/edit.html.twig', [
            'profileForm' => $form->createView(),
            'persona' => $persona,
        ]);
    }
}
