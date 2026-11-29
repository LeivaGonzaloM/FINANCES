<?php

namespace App\Controller\Admin;

use App\Service\AdminTableExportService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class TableExportController extends AbstractController
{
    #[Route(
        '/admin/exportar/{table}/{format}',
        name: 'admin_table_export',
        methods: ['GET'],
        requirements: ['table' => '[a-z-]+', 'format' => 'xlsx|pdf'],
    )]
    public function __invoke(string $table, string $format, AdminTableExportService $exports): Response
    {
        return $exports->export($table, $format);
    }
}
