<?php

namespace App\Form;

use App\Entity\Account;
use App\Repository\CurrencyRepository;
use App\Repository\WalletTypeRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class AccountFormType extends AbstractType
{
    public function __construct(
        private readonly CurrencyRepository $currencies,
        private readonly WalletTypeRepository $walletTypes,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $tipoChoices = $this->walletTypes->findActiveChoices();
        if ([] === $tipoChoices) {
            $tipoChoices = [
                'Efectivo' => 'efectivo',
                'Banco' => 'banco',
                'Billetera' => 'billetera',
            ];
        }

        $monedaChoices = $this->currencies->findActiveChoices();
        if ([] === $monedaChoices) {
            $monedaChoices = [
                'Peso argentino (ARS)' => 'ARS',
                'Dólar estadounidense (USD)' => 'USD',
            ];
        }

        $builder
            ->add('nombre', TextType::class, [
                'label' => 'Nombre de la cuenta',
                'attr' => ['placeholder' => 'Ej. Cuenta principal, Efectivo, Mercado Pago'],
            ])
            ->add('tipo', ChoiceType::class, [
                'label' => 'Tipo',
                'choices' => $tipoChoices,
            ])
            ->add('moneda', ChoiceType::class, [
                'label' => 'Moneda',
                'choices' => $monedaChoices,
            ])
            ->add('saldoInicial', TextType::class, [
                'label' => 'Saldo inicial',
                'attr' => ['inputmode' => 'decimal', 'placeholder' => '0.00'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Account::class,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'account';
    }
}
