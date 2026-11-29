<?php

namespace App\Controller\Admin;

use App\Entity\SpendingLimit;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractExportableCrudController<SpendingLimit>
 */
#[IsGranted('ROLE_ADMIN')]
class SpendingLimitCrudController extends AbstractExportableCrudController
{
    public static function getEntityFqcn(): string
    {
        return SpendingLimit::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Límite de gasto')
            ->setEntityLabelInPlural('Límites de gasto')
            ->setDefaultSort(['nombre' => 'ASC'])
            ->setSearchFields(['nombre', 'periodo']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('nombre', 'Nombre');
        yield ChoiceField::new('periodo', 'Período')
            ->setChoices([
                'Por día' => SpendingLimit::PERIOD_DAY,
                'Por mes' => SpendingLimit::PERIOD_MONTH,
                'Por año' => SpendingLimit::PERIOD_YEAR,
            ]);
        yield MoneyField::new('montoLimite', 'Monto máximo')
            ->setCurrency('ARS')
            ->setStoredAsCents(false);
        yield AssociationField::new('category', 'Categoría');
        yield BooleanField::new('activo', 'Activo');
        yield AssociationField::new('user', 'Usuario');
    }
}
