<?php

namespace App\Controller;

use App\Entity\Persona;
use App\Entity\User;
use App\Form\RegistrationStep1Type;
use App\Form\RegistrationStep2Type;
use App\Service\ProfilePhotoStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class RegistrationController extends AbstractController
{
    public function __construct(
        private readonly ProfilePhotoStorage $photos,
    ) {
    }

    #[Route('/register', name: 'app_register')]
    public function register(Request $request): Response
    {
        // Punto de entrada explícito: reinicia un registro a medias.
        $request->getSession()->remove('registration_user');

        return $this->redirectToRoute('app_register_step1');
    }

    #[Route('/register/step1', name: 'app_register_step1')]
    public function step1(
        Request $request,
        UserPasswordHasherInterface $userPasswordHasher,
        ValidatorInterface $validator,
        EntityManagerInterface $entityManager,
        Security $security,
    ): Response {
        $session = $request->getSession();

        // Paso 1: credenciales.
        if (!$session->has('registration_user')) {
            $user = new User();
            $form = $this->createForm(RegistrationStep1Type::class, $user);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                // Nunca guardamos la contraseña en claro en la sesión.
                $passwordHash = $userPasswordHasher->hashPassword(
                    $user,
                    $form->get('plainPassword')->getData(),
                );

                $session->set('registration_user', [
                    'username' => $user->getUsername(),
                    'email' => $user->getEmail(),
                    'passwordHash' => $passwordHash,
                ]);

                return $this->redirectToRoute('app_register_step1');
            }

            return $this->render('registration/step1.html.twig', [
                'registrationForm' => $form->createView(),
            ]);
        }

        // Paso 2: datos personales y persistencia final.
        return $this->renderStep2($request, $validator, $entityManager, $security);
    }

    private function renderStep2(Request $request, ValidatorInterface $validator, EntityManagerInterface $entityManager, Security $security): Response
    {
        if (!$request->getSession()->has('registration_user')) {
            return $this->redirectToRoute('app_register_step1');
        }

        $persona = new Persona();
        $form = $this->createForm(RegistrationStep2Type::class, $persona);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $userData = $request->getSession()->get('registration_user');

            $user = new User();
            $user->setUsername($userData['username']);
            $user->setEmail($userData['email']);
            $user->setPassword($userData['passwordHash']);
            $user->setIsActive(true);
            $user->setCreatedAt(new \DateTimeImmutable());
            $user->setPersona($persona);
            $persona->setUser($user);
            $persona->setFotoPerfil($this->photos->upload(
                $form->get('fotoPerfilArchivo')->getData(),
                $persona->getFotoPerfil(),
                'registro',
            ));

            // Revalidamos unicidad por si otro registro se creó entre el paso 1 y el 2.
            $violations = $validator->validate($user);
            if (0 === \count($violations)) {
                $entityManager->persist($user);
                $entityManager->persist($persona);
                $entityManager->flush();

                $request->getSession()->remove('registration_user');

                return $security->login($user, 'form_login', 'main');
            }

            foreach ($violations as $violation) {
                $form->addError(new FormError($violation->getMessage()));
            }
        }

        return $this->render('registration/step2.html.twig', [
            'registrationForm' => $form->createView(),
        ]);
    }
}
