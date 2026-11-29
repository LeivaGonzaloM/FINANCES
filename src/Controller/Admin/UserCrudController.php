<?php

namespace App\Controller\Admin;

use App\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class UserCrudController extends AbstractExportableCrudController
{
    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Usuario')
            ->setEntityLabelInPlural('Usuarios')
            ->setDefaultSort(['email' => 'ASC'])
            ->setSearchFields(['email', 'username']);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            yield TextField::new('email', 'Correo Electrónico'),
            yield TextField::new('username', 'Nombre de Usuario'),
            yield ArrayField::new('roles', 'Roles de Seguridad')->hideOnForm(),
            yield BooleanField::new('isActive', 'Activo'),
            yield DateTimeField::new('createdAt', 'Fecha de Creación')->hideOnForm(),
        ];
    }

    public function configureActions(Actions $actions): Actions
    {
        // El alta se hace con el registro público; desde aquí no se puede
        // establecer la contraseña (columna NOT NULL).
        return parent::configureActions($actions)->disable(Action::NEW);
    }
}
