<?php

namespace App\Form;

use App\Entity\Account;
use App\Entity\SavingsGoal;
use App\Entity\User;
use App\Repository\AccountRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Bundle\SecurityBundle\Security;

final class SavingsGoalFormType extends AbstractType
{
    private const ICONS = [
        '🐖 Ahorro' => 'bi bi-piggy-bank',
        '🏖️ Vacaciones' => 'bi bi-airplane',
        '🏠 Hogar' => 'bi bi-house-door',
        '🚗 Auto' => 'bi bi-car-front',
        '🎓 Estudios' => 'bi bi-mortarboard',
        '📱 Tecnología' => 'bi bi-phone',
        '🎯 Otro objetivo' => 'bi bi-bullseye',
    ];

    public function __construct(private readonly Security $security)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var User $user */
        $user = $this->security->getUser();

        $builder
            ->add('nombre', TextType::class, [
                'label' => 'Nombre del objetivo',
                'attr' => ['placeholder' => 'Ej. Viaje de verano'],
            ])
            ->add('icono', ChoiceType::class, [
                'label' => 'Ícono',
                'choices' => self::ICONS,
            ])
            ->add('descripcion', TextareaType::class, [
                'label' => 'Descripción',
                'required' => false,
                'attr' => ['rows' => 2, 'placeholder' => '¿Para qué estás ahorrando?'],
            ])
            ->add('montoObjetivo', TextType::class, [
                'label' => 'Monto objetivo',
                'attr' => ['inputmode' => 'decimal', 'placeholder' => '0.00'],
            ])
            ->add('montoActual', TextType::class, [
                'label' => 'Monto ahorrado hasta hoy',
                'attr' => ['inputmode' => 'decimal', 'placeholder' => '0.00'],
            ])
            ->add('fechaObjetivo', DateType::class, [
                'label' => 'Fecha deseada',
                'required' => false,
                'widget' => 'single_text',
            ])
            ->add('account', EntityType::class, [
                'label' => 'Cuenta donde guardás el ahorro',
                'class' => Account::class,
                'required' => false,
                'placeholder' => 'Sin cuenta asociada',
                'choice_label' => 'nombre',
                'query_builder' => static fn (AccountRepository $repository) => $repository
                    ->createQueryBuilder('a')
                    ->where('a.user = :user')
                    ->setParameter('user', $user)
                    ->orderBy('a.nombre', 'ASC'),
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SavingsGoal::class,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'savings_goal';
    }
}
