<?php

namespace App\Controller\Admin;

use App\Entity\Transaction;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class TransactionCrudController extends AbstractExportableCrudController
{
    public static function getEntityFqcn(): string
    {
        return Transaction::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Transacción')
            ->setEntityLabelInPlural('Transacciones')
            ->setDefaultSort(['fecha' => 'DESC'])
            ->setSearchFields(['descripcion', 'tipo'])
            ->setPaginatorPageSize(25);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            yield DateTimeField::new('fecha', 'Fecha y Hora'),
            yield ChoiceField::new('tipo', 'Tipo')->setChoices([
                'Gasto' => 'gasto',
                'Ingreso' => 'ingreso',
                'Transferencia' => 'transferencia',
            ]),
            yield MoneyField::new('monto', 'Monto')->setCurrency('ARS')->setStoredAsCents(false),
            yield TextareaField::new('descripcion', 'Descripción')->hideOnIndex(),
            yield AssociationField::new('account', 'Cuenta'),
            yield AssociationField::new('category', 'Categoría'),
            yield TextField::new('uuidOffline', 'UUID Offline')->hideOnForm(),
            yield BooleanField::new('sincronizado', 'Sincronizado'),
            yield AssociationField::new('user', 'Usuario'),
        ];
    }
}
