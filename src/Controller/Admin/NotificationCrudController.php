<?php

namespace App\Controller\Admin;

use App\Entity\Notification;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CodeEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractExportableCrudController<Notification>
 */
#[IsGranted('ROLE_ADMIN')]
class NotificationCrudController extends AbstractExportableCrudController
{
    public static function getEntityFqcn(): string
    {
        return Notification::class;
    }

    public function configureActions(Actions $actions): Actions
    {
        // Las notificaciones se generan desde el sistema, nunca a mano.
        return parent::configureActions($actions)
            ->disable(Action::NEW, Action::EDIT, Action::DELETE, Action::BATCH_DELETE);
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Notificación')
            ->setEntityLabelInPlural('Notificaciones')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setSearchFields(['titulo', 'mensaje', 'tipo']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('createdAt', 'Fecha');
        yield TextField::new('titulo', 'Título');
        yield TextField::new('tipo', 'Tipo');
        yield AssociationField::new('user', 'Usuario');
        yield BooleanField::new('leido', 'Leída');
        yield TextField::new('mensaje', 'Mensaje')->hideOnIndex();
        yield CodeEditorField::new('datos', 'Datos (JSON)')->hideOnIndex();
    }
}
