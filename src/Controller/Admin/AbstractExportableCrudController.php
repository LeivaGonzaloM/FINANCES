<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;

/**
 * Añade las acciones globales de exportación a todas las tablas del back
 * office. La tabla se deriva del nombre de la entidad, de modo que no hay que
 * repetir configuración en cada controlador.
 *
 * @template T of object
 * @extends AbstractCrudController<T>
 */
abstract class AbstractExportableCrudController extends AbstractCrudController
{
    public function configureActions(Actions $actions): Actions
    {
        $table = $this->exportTable();

        return parent::configureActions($actions)
            ->add(Crud::PAGE_INDEX, Action::new('export_excel', 'Exportar Excel', 'fa fa-file-excel')
                ->linkToRoute('admin_table_export', ['table' => $table, 'format' => 'xlsx'])
                ->createAsGlobalAction()
                ->addCssClass('btn-export-table'))
            ->add(Crud::PAGE_INDEX, Action::new('export_pdf', 'Exportar PDF', 'fa fa-file-pdf')
                ->linkToRoute('admin_table_export', ['table' => $table, 'format' => 'pdf'])
                ->createAsGlobalAction()
                ->addCssClass('btn-export-table'));
    }

    private function exportTable(): string
    {
        $shortName = (new \ReflectionClass(static::getEntityFqcn()))->getShortName();

        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $shortName));
    }
}
