<?php

namespace App\Form;

use App\Entity\Account;
use App\Entity\Category;
use App\Entity\Shortcut;
use App\Entity\User;
use App\Repository\AccountRepository;
use App\Repository\CategoryRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ShortcutFormType extends AbstractType
{
    private const ICONS = [
        '🛒 Compras' => 'bi bi-cart3',
        '🍽️ Comida' => 'bi bi-cup-hot',
        '🚗 Transporte' => 'bi bi-car-front',
        '🏠 Hogar' => 'bi bi-house-door',
        '💡 Servicios' => 'bi bi-lightbulb',
        '💰 Cobro' => 'bi bi-cash-coin',
        '💼 Honorarios' => 'bi bi-briefcase',
        '🎯 Inversión' => 'bi bi-graph-up-arrow',
        '⚡ Otro' => 'bi bi-lightning-charge',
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
                'label' => 'Nombre de la suscripción',
                'attr' => ['placeholder' => 'Ej. Netflix, Alquiler, Expensas, Venta fija'],
            ])
            ->add('icono', ChoiceType::class, [
                'label' => 'Ícono',
                'choices' => self::ICONS,
            ])
            ->add('tipo', ChoiceType::class, [
                'label' => 'Tipo',
                'choices' => [
                    '💳 Gasto' => 'gasto',
                    '💰 Ingreso' => 'ingreso',
                ],
            ])
            ->add('monto', TextType::class, [
                'label' => 'Monto',
                'attr' => ['inputmode' => 'decimal', 'placeholder' => '0.00'],
            ])
            ->add('account', EntityType::class, [
                'label' => 'Cuenta / Billetera',
                'class' => Account::class,
                'choice_label' => 'nombre',
                'query_builder' => static fn (AccountRepository $repository) => $repository
                    ->createQueryBuilder('a')
                    ->where('a.user = :user')
                    ->setParameter('user', $user)
                    ->orderBy('a.nombre', 'ASC'),
            ])
            ->add('category', EntityType::class, [
                'label' => 'Categoría',
                'class' => Category::class,
                'required' => false,
                'placeholder' => 'Sin categoría',
                'choice_label' => 'nombre',
                'query_builder' => static fn (CategoryRepository $repository) => $repository
                    ->createQueryBuilder('c')
                    ->where('(c.user = :user OR c.user IS NULL)')
                    ->setParameter('user', $user)
                    ->orderBy('c.nombre', 'ASC'),
            ])
            ->add('descripcion', TextareaType::class, [
                'label' => 'Descripción',
                'required' => false,
                'attr' => ['rows' => 2, 'placeholder' => 'Detalle que se precargará en el movimiento'],
            ])
            ->add('dia', IntegerType::class, [
                'label' => 'Día del mes',
                'help' => 'Si el mes no tiene ese día (por ejemplo, 31 en febrero), se usa el último día disponible.',
                'attr' => ['min' => 1, 'max' => 31, 'inputmode' => 'numeric'],
            ])
            ->add('avisoDias', IntegerType::class, [
                'label' => 'Avisar días antes',
                'help' => 'Te avisaremos en el centro de notificaciones antes del débito.',
                'attr' => ['min' => 0, 'max' => 30, 'inputmode' => 'numeric'],
            ])
            ->add('autoRegistrar', CheckboxType::class, [
                'label' => 'Registrar el movimiento automáticamente',
                'help' => 'Cuando llegue el día, se crea el gasto o ingreso sin que tengas que cargarlo.',
                'required' => false,
            ])
            ->add('activo', CheckboxType::class, [
                'label' => 'Suscripción activa',
                'help' => 'Desmarcá para pausar el aviso y el registro automático.',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Shortcut::class,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'shortcut';
    }
}
