<?php

namespace App\Form;

use App\Dto\AdminProfileData;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AdminProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'Correo electrónico',
                'attr' => ['autocomplete' => 'email'],
            ])
            ->add('username', TextType::class, [
                'label' => 'Nombre de usuario',
                'attr' => ['autocomplete' => 'username'],
            ])
            ->add('newPassword', PasswordType::class, [
                'label' => 'Nueva contraseña',
                'required' => false,
                'mapped' => true,
                'help' => 'Dejala vacía para conservar la contraseña actual.',
                'attr' => ['autocomplete' => 'new-password'],
            ])
            ->add('repeatPassword', PasswordType::class, [
                'label' => 'Repetir contraseña',
                'required' => false,
                'mapped' => true,
                'attr' => ['autocomplete' => 'new-password'],
            ])
            ->add('nombre', TextType::class, ['label' => 'Nombre'])
            ->add('apellido', TextType::class, ['label' => 'Apellido'])
            ->add('dni', TextType::class, ['label' => 'DNI'])
            ->add('telefono', TelType::class, [
                'label' => 'Teléfono',
                'required' => false,
            ])
            ->add('direccion', TextType::class, ['label' => 'Dirección'])
            ->add('tipoPerfil', ChoiceType::class, [
                'label' => 'Tipo de perfil',
                'choices' => [
                    'Personal' => 'personal',
                    'Empresarial' => 'empresarial',
                ],
            ])
            ->add('razonSocial', TextType::class, [
                'label' => 'Razón social',
                'required' => false,
                'help' => 'Obligatoria solo para perfiles empresariales.',
            ])
            ->add('fotoPerfil', TextType::class, [
                'label' => 'URL de la foto',
                'required' => false,
                'help' => 'Si subís una imagen, esta URL se reemplaza automáticamente.',
            ])
            ->add('fotoPerfilArchivo', FileType::class, [
                'label' => 'Subir foto desde el dispositivo',
                'required' => false,
                'mapped' => true,
                'help' => 'JPEG, PNG o WebP · máximo 2 MB.',
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => AdminProfileData::class,
        ]);
    }
}
