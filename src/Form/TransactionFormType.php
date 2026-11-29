<?php

namespace App\Form;

use App\Entity\Account;
use App\Entity\Category;
use App\Entity\Transaction;
use App\Entity\User;
use App\Repository\AccountRepository;
use App\Repository\CategoryRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class TransactionFormType extends AbstractType
{
    public function __construct(private readonly Security $security)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var User $user */
        $user = $this->security->getUser();

        $builder
            ->add('tipo', ChoiceType::class, [
                'label' => 'Tipo de movimiento',
                'choices' => [
                    '🟢 Ingreso / Cobro' => 'ingreso',
                    '🔴 Egreso / Gasto' => 'gasto',
                    '🔵 Transferencia' => 'transferencia',
                ],
            ])
            ->add('monto', TextType::class, [
                'label' => 'Monto',
                'attr' => ['inputmode' => 'decimal', 'placeholder' => '0.00'],
            ])
            ->add('fecha', DateTimeType::class, [
                'label' => 'Fecha de operación',
                'widget' => 'single_text',
                'html5' => true,
            ])
            ->add('account', EntityType::class, [
                'label' => 'Cuenta / Billetera',
                'class' => Account::class,
                'choice_label' => static fn (Account $account): string => \sprintf(
                    '%s (%s)',
                    $account->getNombre() ?? '',
                    $account->getMoneda() ?? '',
                ),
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
                'label' => 'Descripción / Observaciones',
                'required' => false,
                'attr' => ['rows' => 3, 'placeholder' => 'Detalle del movimiento...'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Transaction::class,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'transaction';
    }
}
