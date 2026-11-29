<?php

namespace App\Controller\Admin;

use App\Dto\AdminProfileData;
use App\Entity\Persona;
use App\Entity\User;
use App\Form\AdminProfileType;
use App\Service\ProfilePhotoStorage;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AdminRoute('/perfil', name: 'profile')]
#[IsGranted('ROLE_ADMIN')]
final class ProfileController extends AbstractController
{
    public function __construct(
        private readonly ProfilePhotoStorage $photos,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[AdminRoute('/', name: 'index')]
    public function index(Request $request, EntityManagerInterface $entityManager): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $persona = $user->getPersona();

        if (null === $persona) {
            $persona = new Persona();
            $persona->setUser($user);
            $user->setPersona($persona);
        }

        $data = AdminProfileData::from($user, $persona);
        $form = $this->createForm(AdminProfileType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data->fotoPerfil = $this->photos->upload(
                $data->fotoPerfilArchivo,
                $data->fotoPerfil,
                sprintf('admin-%d', $user->getId() ?? 0),
            );

            $user->setEmail($data->email);
            $user->setUsername($data->username);

            if (null !== $data->newPassword && '' !== $data->newPassword) {
                $user->setPassword($this->passwordHasher->hashPassword($user, $data->newPassword));
            }

            $persona->setNombre($data->nombre);
            $persona->setApellido($data->apellido);
            $persona->setDni($data->dni);
            $persona->setTelefono($data->telefono);
            $persona->setDireccion($data->direccion);
            $persona->setTipoPerfil($data->tipoPerfil);
            $persona->setRazonSocial($data->razonSocial);
            $persona->setFotoPerfil($data->fotoPerfil);

            // La validación del DTO cubre los campos; esto comprueba reglas de
            // entidad que solo se pueden evaluar sobre el usuario real (unicidad).
            foreach ($this->validator->validate($user) as $violation) {
                $field = $violation->getPropertyPath();
                $error = new FormError($violation->getMessage());
                if ('' !== $field && $form->has($field)) {
                    $form->get($field)->addError($error);
                } else {
                    $form->addError($error);
                }
            }

            if (0 === \count($form->getErrors(true))) {
                $entityManager->persist($user);
                $entityManager->persist($persona);
                $entityManager->flush();

                $this->addFlash('success', 'Tu perfil de administrador se actualizó correctamente.');

                return $this->redirectToRoute('admin_profile_index');
            }
        }

        return $this->render('admin/profile/index.html.twig', [
            'form' => $form->createView(),
            'user' => $user,
            'persona' => $persona,
        ]);
    }
}
