<?php

namespace App\Controller\Admin;

use App\Entity\WalletType;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class WalletTypeCrudController extends AbstractExportableCrudController
{
    public static function getEntityFqcn(): string
    {
        return WalletType::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Tipo de billetera')
            ->setEntityLabelInPlural('Tipos de billetera')
            ->setDefaultSort(['nombre' => 'ASC'])
            ->setSearchFields(['codigo', 'nombre', 'descripcion']);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            yield IdField::new('id')->hideOnForm(),
            yield TextField::new('codigo', 'Código')
                ->setHelp('Minúsculas, números, guiones o guiones bajos. Ejemplo: banco.'),
            yield TextField::new('nombre', 'Nombre'),
            yield TextareaField::new('descripcion', 'Descripción'),
            yield TextField::new('icono', 'Icono Bootstrap'),
            yield BooleanField::new('activo', 'Habilitado'),
        ];
    }
}
