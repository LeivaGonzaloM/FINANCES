<?php

namespace App\Controller\Admin;

use App\Entity\Auditoria;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CodeEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class AuditoriaCrudController extends AbstractExportableCrudController
{
    public static function getEntityFqcn(): string
    {
        return Auditoria::class;
    }

    // Bloqueamos cualquier manipulación manual para proteger los logs
    public function configureActions(Actions $actions): Actions
    {
        return parent::configureActions($actions)
            ->disable(Action::NEW, Action::EDIT, Action::DELETE, Action::BATCH_DELETE);
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Registro de auditoría')
            ->setEntityLabelInPlural('Auditoría')
            ->setDefaultSort(['fechaHora' => 'DESC'])
            ->setSearchFields(['accion', 'entidadAfectada', 'ipAddress'])
            ->setPaginatorPageSize(25);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            yield DateTimeField::new('fechaHora', 'Fecha y Hora'),
            yield TextField::new('accion', 'Acción (CREATE/UPDATE/DELETE/LOGIN)'),
            yield TextField::new('entidadAfectada', 'Entidad'),
            yield IntegerField::new('entidadId', 'ID Afectado'),
            yield AssociationField::new('user', 'Usuario'),
            yield TextField::new('ipAddress', 'Dirección IP'),
            yield CodeEditorField::new('datosAnteriores', 'Datos Anteriores (JSON)')->hideOnIndex(),
            yield CodeEditorField::new('datosNuevos', 'Datos Nuevos (JSON)')->hideOnIndex(),
        ];
    }
}
