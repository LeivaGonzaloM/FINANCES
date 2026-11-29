<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\SpendingLimit;
use App\Entity\User;
use App\Repository\CategoryRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Bundle\SecurityBundle\Security;

final class SpendingLimitFormType extends AbstractType
{
    public function __construct(private readonly Security $security)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var User $user */
        $user = $this->security->getUser();

        $builder
            ->add('nombre', TextType::class, [
                'label' => 'Nombre del límite',
                'attr' => ['placeholder' => 'Ej. No gastar más de $50.000 por mes'],
            ])
            ->add('periodo', ChoiceType::class, [
                'label' => 'Período',
                'choices' => [
                    'Por día' => SpendingLimit::PERIOD_DAY,
                    'Por mes' => SpendingLimit::PERIOD_MONTH,
                    'Por año' => SpendingLimit::PERIOD_YEAR,
                ],
            ])
            ->add('montoLimite', TextType::class, [
                'label' => 'Monto máximo',
                'attr' => ['inputmode' => 'decimal', 'placeholder' => '0.00'],
            ])
            ->add('category', EntityType::class, [
                'label' => 'Categoría',
                'class' => Category::class,
                'required' => false,
                'placeholder' => 'Todos los gastos',
                'choice_label' => 'nombre',
                'query_builder' => static fn (CategoryRepository $repository) => $repository
                    ->createQueryBuilder('c')
                    ->where('(c.user = :user OR c.user IS NULL)')
                    ->andWhere('c.tipo = :tipo')
                    ->setParameter('user', $user)
                    ->setParameter('tipo', 'gasto')
                    ->orderBy('c.nombre', 'ASC'),
            ])
            ->add('activo', CheckboxType::class, [
                'label' => 'Límite activo',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SpendingLimit::class,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'spending_limit';
    }
}
