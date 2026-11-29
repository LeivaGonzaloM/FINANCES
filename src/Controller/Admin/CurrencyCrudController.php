<?php

namespace App\Controller\Admin;

use App\Entity\Currency;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class CurrencyCrudController extends AbstractExportableCrudController
{
    public static function getEntityFqcn(): string
    {
        return Currency::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Moneda')
            ->setEntityLabelInPlural('Monedas')
            ->setDefaultSort(['codigo' => 'ASC'])
            ->setSearchFields(['codigo', 'nombre', 'simbolo']);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            yield IdField::new('id')->hideOnForm(),
            yield TextField::new('codigo', 'Código')
                ->setHelp('Entre 2 y 10 letras mayúsculas. Ejemplo: CLP.'),
            yield TextField::new('nombre', 'Nombre'),
            yield TextField::new('simbolo', 'Símbolo'),
            yield IntegerField::new('decimales', 'Decimales'),
            yield BooleanField::new('activo', 'Habilitada'),
        ];
    }
}
