<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class CategoryCrudController extends AbstractExportableCrudController
{
    public static function getEntityFqcn(): string
    {
        return Category::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Categoría')
            ->setEntityLabelInPlural('Categorías')
            ->setDefaultSort(['nombre' => 'ASC'])
            ->setSearchFields(['nombre', 'tipo']);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            yield TextField::new('nombre', 'Nombre de Categoría'),
            yield ChoiceField::new('tipo', 'Tipo')->setChoices([
                'Gasto' => 'gasto',
                'Ingreso' => 'ingreso',
            ]),
            yield TextField::new('colorHex', 'Color (#HEX)'),
            yield TextField::new('icono', 'Icono (Clase CSS/FontAwesome)'),
            yield AssociationField::new('user', 'Usuario (Null = Global)'),
        ];
    }
}
