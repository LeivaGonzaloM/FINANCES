<?php

namespace App\Controller\Admin;

use App\Entity\Account;
use App\Repository\CurrencyRepository;
use App\Repository\WalletTypeRepository;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class AccountCrudController extends AbstractExportableCrudController
{
    public function __construct(
        private readonly CurrencyRepository $currencies,
        private readonly WalletTypeRepository $walletTypes,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Account::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Cuenta')
            ->setEntityLabelInPlural('Cuentas')
            ->setDefaultSort(['nombre' => 'ASC'])
            ->setSearchFields(['nombre', 'tipo', 'moneda']);
    }

    public function configureFields(string $pageName): iterable
    {
        $tipoChoices = $this->walletTypes->findActiveChoices();
        if ([] === $tipoChoices) {
            $tipoChoices = [
                'Efectivo' => 'efectivo',
                'Banco' => 'banco',
                'Billetera Virtual' => 'billetera',
            ];
        }

        $monedaChoices = $this->currencies->findActiveChoices();
        if ([] === $monedaChoices) {
            $monedaChoices = [
                'ARS ($)' => 'ARS',
                'USD (US$)' => 'USD',
            ];
        }

        return [
            yield IdField::new('id')->hideOnForm(),
            yield TextField::new('nombre', 'Nombre de la Cuenta'),
            yield ChoiceField::new('tipo', 'Tipo')->setChoices($tipoChoices),
            yield MoneyField::new('saldoInicial', 'Saldo Inicial')
                ->setCurrencyPropertyPath('moneda')
                ->setStoredAsCents(false),
            yield ChoiceField::new('moneda', 'Moneda')->setChoices($monedaChoices),
            yield AssociationField::new('user', 'Propietario'),
        ];
    }
}
