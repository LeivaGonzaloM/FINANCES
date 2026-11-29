<?php

namespace App\Form;

use App\Dto\ContactMessage;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ContactFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nombre', TextType::class, [
                'label' => 'Tu nombre',
                'attr' => [
                    'class' => 'form-control apple-glass-input',
                    'placeholder' => 'Nombre y apellido',
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Tu correo',
                'attr' => [
                    'class' => 'form-control apple-glass-input',
                    'placeholder' => 'nombre@ejemplo.com',
                ],
            ])
            ->add('asunto', TextType::class, [
                'label' => 'Asunto',
                'required' => false,
                'attr' => [
                    'class' => 'form-control apple-glass-input',
                    'placeholder' => '¿En qué podemos ayudarte?',
                ],
            ])
            ->add('mensaje', TextareaType::class, [
                'label' => 'Mensaje',
                'attr' => [
                    'class' => 'form-control apple-glass-input',
                    'rows' => 4,
                    'placeholder' => 'Contanos qué necesitás...',
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ContactMessage::class,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'contact';
    }
}
