<?php

namespace App\Controller\Admin;

use App\Entity\SavingsGoal;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractExportableCrudController<SavingsGoal>
 */
#[IsGranted('ROLE_ADMIN')]
class SavingsGoalCrudController extends AbstractExportableCrudController
{
    public static function getEntityFqcn(): string
    {
        return SavingsGoal::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Objetivo de ahorro')
            ->setEntityLabelInPlural('Objetivos de ahorro')
            ->setDefaultSort(['nombre' => 'ASC'])
            ->setSearchFields(['nombre', 'descripcion']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('nombre', 'Nombre');
        yield MoneyField::new('montoObjetivo', 'Objetivo')
            ->setCurrency('ARS')
            ->setStoredAsCents(false);
        yield MoneyField::new('montoActual', 'Ahorrado')
            ->setCurrency('ARS')
            ->setStoredAsCents(false);
        yield DateField::new('fechaObjetivo', 'Fecha deseada');
        yield BooleanField::new('completada', 'Completada');
        yield AssociationField::new('account', 'Cuenta');
        yield AssociationField::new('user', 'Usuario');
    }
}
