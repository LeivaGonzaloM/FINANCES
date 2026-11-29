<?php

namespace App\Form;

use App\Entity\Persona;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RegistrationStep2Type extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nombre', TextType::class, ['label' => 'Nombre'])
            ->add('apellido', TextType::class, ['label' => 'Apellido'])
            ->add('dni', TextType::class, ['label' => 'DNI'])
            ->add('direccion', TextType::class, ['label' => 'Dirección'])
            ->add('telefono', TelType::class, [
                'required' => false,
                'label' => 'Teléfono (Opcional)'
            ])
            ->add('tipoPerfil', ChoiceType::class, [
                'choices' => [
                    'Personal' => 'personal',
                    'Empresarial' => 'empresarial',
                ],
                'label' => 'Tipo de Perfil'
            ])
            ->add('razonSocial', TextType::class, [
                'required' => false,
                'label' => 'Razón Social (Solo si es Empresarial)'
            ])
            ->add('fotoPerfil', TextType::class, [
                'required' => false,
                'label' => 'URL Foto de Perfil (Opcional)'
            ])
            ->add('fotoPerfilArchivo', FileType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'Subir foto desde el dispositivo (Opcional)',
                'help' => 'JPEG, PNG o WebP · máximo 2 MB. Si subís una imagen, reemplaza la URL.',
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
                'constraints' => [
                    new Image(
                        maxSize: '2M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        maxSizeMessage: 'La imagen no debe superar los 2 MB.',
                        mimeTypesMessage: 'Usá una imagen JPEG, PNG o WebP.',
                    ),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Persona::class,
        ]);
    }
}
