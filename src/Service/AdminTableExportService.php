<?php

namespace App\Service;

use App\Entity\Account;
use App\Entity\Auditoria;
use App\Entity\Category;
use App\Entity\Currency;
use App\Entity\Notification;
use App\Entity\Persona;
use App\Entity\SavingsGoal;
use App\Entity\SpendingLimit;
use App\Entity\Transaction;
use App\Entity\User;
use App\Entity\WalletType;
use Doctrine\ORM\EntityManagerInterface;
use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * Exporta el contenido completo de cada tabla del back office. Las columnas
 * se declaran explícitamente para no filtrar campos sensibles (por ejemplo,
 * el hash de contraseña de User).
 */
final readonly class AdminTableExportService
{
    /**
     * Cada columna es [etiqueta, ruta de propiedad, tipo de formato].
     */
    private const TABLES = [
        'account' => [
            'entity' => Account::class,
            'label' => 'Cuentas',
            'order' => ['id' => 'ASC'],
            'columns' => [
                ['ID', 'id', 'text'],
                ['Nombre', 'nombre', 'text'],
                ['Tipo', 'tipo', 'text'],
                ['Saldo inicial', 'saldoInicial', 'money'],
                ['Moneda', 'moneda', 'text'],
                ['Usuario', 'user.email', 'text'],
            ],
        ],
        'auditoria' => [
            'entity' => Auditoria::class,
            'label' => 'Auditoría',
            'order' => ['fechaHora' => 'DESC'],
            'columns' => [
                ['ID', 'id', 'text'],
                ['Fecha y hora', 'fechaHora', 'date'],
                ['Acción', 'accion', 'text'],
                ['Entidad', 'entidadAfectada', 'text'],
                ['ID entidad', 'entidadId', 'text'],
                ['Usuario', 'user.email', 'text'],
                ['IP', 'ipAddress', 'text'],
                ['Datos anteriores', 'datosAnteriores', 'json'],
                ['Datos nuevos', 'datosNuevos', 'json'],
                ['User agent', 'userAgent', 'text'],
            ],
        ],
        'category' => [
            'entity' => Category::class,
            'label' => 'Categorías',
            'order' => ['nombre' => 'ASC'],
            'columns' => [
                ['ID', 'id', 'text'],
                ['Nombre', 'nombre', 'text'],
                ['Tipo', 'tipo', 'text'],
                ['Color', 'colorHex', 'text'],
                ['Icono', 'icono', 'text'],
                ['Usuario', 'user.email', 'text'],
            ],
        ],
        'currency' => [
            'entity' => Currency::class,
            'label' => 'Monedas',
            'order' => ['codigo' => 'ASC'],
            'columns' => [
                ['ID', 'id', 'text'],
                ['Código', 'codigo', 'text'],
                ['Nombre', 'nombre', 'text'],
                ['Símbolo', 'simbolo', 'text'],
                ['Decimales', 'decimales', 'text'],
                ['Habilitada', 'activo', 'bool'],
            ],
        ],
        'wallet-type' => [
            'entity' => WalletType::class,
            'label' => 'Tipos de billetera',
            'order' => ['nombre' => 'ASC'],
            'columns' => [
                ['ID', 'id', 'text'],
                ['Código', 'codigo', 'text'],
                ['Nombre', 'nombre', 'text'],
                ['Descripción', 'descripcion', 'text'],
                ['Icono', 'icono', 'text'],
                ['Habilitado', 'activo', 'bool'],
            ],
        ],
        'notification' => [
            'entity' => Notification::class,
            'label' => 'Notificaciones',
            'order' => ['createdAt' => 'DESC'],
            'columns' => [
                ['ID', 'id', 'text'],
                ['Fecha', 'createdAt', 'date'],
                ['Tipo', 'tipoLabel', 'text'],
                ['Título', 'titulo', 'text'],
                ['Mensaje', 'mensaje', 'text'],
                ['Leída', 'leido', 'bool'],
                ['Usuario', 'user.email', 'text'],
            ],
        ],
        'persona' => [
            'entity' => Persona::class,
            'label' => 'Perfiles',
            'order' => ['apellido' => 'ASC', 'nombre' => 'ASC'],
            'columns' => [
                ['ID', 'id', 'text'],
                ['Nombre', 'nombre', 'text'],
                ['Apellido', 'apellido', 'text'],
                ['DNI', 'dni', 'text'],
                ['Teléfono', 'telefono', 'text'],
                ['Dirección', 'direccion', 'text'],
                ['Tipo de perfil', 'tipoPerfil', 'text'],
                ['Razón social', 'razonSocial', 'text'],
                ['Usuario', 'user.email', 'text'],
            ],
        ],
        'savings-goal' => [
            'entity' => SavingsGoal::class,
            'label' => 'Objetivos de ahorro',
            'order' => ['id' => 'ASC'],
            'columns' => [
                ['ID', 'id', 'text'],
                ['Nombre', 'nombre', 'text'],
                ['Descripción', 'descripcion', 'text'],
                ['Objetivo', 'montoObjetivo', 'money'],
                ['Ahorrado', 'montoActual', 'money'],
                ['Progreso', 'progreso', 'percent'],
                ['Fecha objetivo', 'fechaObjetivo', 'date'],
                ['Completada', 'completada', 'bool'],
                ['Cuenta', 'account.nombre', 'text'],
                ['Usuario', 'user.email', 'text'],
            ],
        ],
        'spending-limit' => [
            'entity' => SpendingLimit::class,
            'label' => 'Límites de gasto',
            'order' => ['id' => 'ASC'],
            'columns' => [
                ['ID', 'id', 'text'],
                ['Nombre', 'nombre', 'text'],
                ['Período', 'periodoLabel', 'text'],
                ['Límite', 'montoLimite', 'money'],
                ['Activo', 'activo', 'bool'],
                ['Alerta', 'alertaPeriodo', 'text'],
                ['Categoría', 'category.nombre', 'text'],
                ['Creado', 'createdAt', 'date'],
                ['Usuario', 'user.email', 'text'],
            ],
        ],
        'transaction' => [
            'entity' => Transaction::class,
            'label' => 'Transacciones',
            'order' => ['fecha' => 'DESC'],
            'columns' => [
                ['ID', 'id', 'text'],
                ['Fecha', 'fecha', 'date'],
                ['Tipo', 'tipo', 'text'],
                ['Descripción', 'descripcion', 'text'],
                ['Monto', 'monto', 'money'],
                ['Cuenta', 'account.nombre', 'text'],
                ['Categoría', 'category.nombre', 'text'],
                ['Sincronizado', 'sincronizado', 'bool'],
                ['UUID offline', 'uuidOffline', 'text'],
                ['Usuario', 'user.email', 'text'],
            ],
        ],
        'user' => [
            'entity' => User::class,
            'label' => 'Usuarios',
            'order' => ['id' => 'ASC'],
            'columns' => [
                ['ID', 'id', 'text'],
                ['Email', 'email', 'text'],
                ['Usuario', 'username', 'text'],
                ['Roles', 'roles', 'roles'],
                ['Activo', 'active', 'bool'],
                ['Creado', 'createdAt', 'date'],
                ['Nombre', 'persona.nombre', 'text'],
                ['Apellido', 'persona.apellido', 'text'],
            ],
        ],
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly PropertyAccessorInterface $propertyAccessor,
    ) {
    }

    /**
     * @return list<array{slug: string, label: string}>
     */
    public function tables(): array
    {
        return array_map(
            static fn (string $slug, array $config): array => ['slug' => $slug, 'label' => $config['label']],
            array_keys(self::TABLES),
            array_values(self::TABLES),
        );
    }

    public function export(string $table, string $format): Response
    {
        if (!isset(self::TABLES[$table])) {
            throw new NotFoundHttpException(sprintf('La tabla "%s" no es exportable.', $table));
        }

        $config = self::TABLES[$table];
        $headers = array_column($config['columns'], 0);
        $rows = [];

        foreach ($this->entityManager->getRepository($config['entity'])->findBy([], $config['order']) as $entity) {
            $row = [];
            foreach ($config['columns'] as [, $path, $type]) {
                $row[] = $this->formatValue($this->read($entity, $path), $type);
            }
            $rows[] = $row;
        }

        $report = [
            'title' => 'FINANCE$ · '.$config['label'],
            'headers' => $headers,
            'rows' => $rows,
        ];

        return match ($format) {
            'pdf' => $this->pdfResponse($report, $table),
            default => $this->xlsxResponse($report, $table),
        };
    }

    private function read(object $entity, string $path): mixed
    {
        $value = $entity;
        foreach (explode('.', $path) as $segment) {
            if (null === $value) {
                return null;
            }
            try {
                $value = $this->propertyAccessor->getValue($value, $segment);
            } catch (\Throwable) {
                return null;
            }
        }

        return $value;
    }

    private function formatValue(mixed $value, string $type): string
    {
        if (null === $value) {
            return '';
        }

        return match ($type) {
            'money' => number_format((float) $value, 2, ',', '.'),
            'percent' => number_format((float) $value, 1, ',', '.').'%',
            'bool' => $value ? 'Sí' : 'No',
            'date' => $value instanceof \DateTimeInterface
                ? $value->format('d/m/Y H:i')
                : (string) $value,
            'json' => \is_string($value)
                ? $value
                : json_encode($value, \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR),
            'roles' => implode(', ', \is_array($value) ? $value : [(string) $value]),
            default => \is_array($value)
                ? implode(', ', $value)
                : (string) $value,
        };
    }

    /**
     * @param array{title: string, headers: list<string>, rows: list<list<string>>} $report
     */
    private function xlsxResponse(array $report, string $table): Response
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr($report['title'], 0, 31));
        $sheet->fromArray([$report['headers'], ...$report['rows']], null, 'A1', true);

        $lastColumn = $sheet->getHighestColumn();
        $sheet->getStyle("A1:{$lastColumn}1")->getFont()->setBold(true);
        $sheet->getStyle("A1:{$lastColumn}1")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFD4AF37');
        $sheet->setAutoFilter("A1:{$lastColumn}{$sheet->getHighestRow()}");
        $sheet->freezePane('A2');

        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = ob_get_clean();

        return $this->fileResponse(
            false === $content ? '' : $content,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $this->filename($table, 'xlsx'),
        );
    }

    /**
     * @param array{title: string, headers: list<string>, rows: list<list<string>>} $report
     */
    private function pdfResponse(array $report, string $table): Response
    {
        $escape = static fn (string $value): string => htmlspecialchars($value, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
        $head = implode('', array_map(static fn (string $header): string => '<th>'.$escape($header).'</th>', $report['headers']));
        $body = '';
        foreach ($report['rows'] as $row) {
            $cells = implode('', array_map(static fn (string $cell): string => '<td>'.$escape($cell).'</td>', $row));
            $body .= '<tr>'.$cells.'</tr>';
        }

        $html = '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><style>
            body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #111; }
            h1 { font-size: 16px; margin: 0 0 12px; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #bbb; padding: 4px; text-align: left; vertical-align: top; }
            th { background: #eee; }
        </style></head><body><h1>'.$escape($report['title']).'</h1><table><thead><tr>'.$head.'</tr></thead><tbody>'.$body.'</tbody></table></body></html>';

        $dompdf = new Dompdf(['defaultFont' => 'DejaVu Sans']);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $this->fileResponse($dompdf->output(), 'application/pdf', $this->filename($table, 'pdf'));
    }

    private function fileResponse(string $content, string $contentType, string $filename): Response
    {
        $encoded = rawurlencode($filename);

        return new Response($content, Response::HTTP_OK, [
            'Content-Type' => $contentType,
            'Content-Disposition' => "attachment; filename=\"{$filename}\"; filename*=UTF-8''{$encoded}",
            'Cache-Control' => 'no-store',
        ]);
    }

    private function filename(string $table, string $extension): string
    {
        return sprintf('finance-admin-%s-%s.%s', $table, (new \DateTimeImmutable())->format('Ymd-His'), $extension);
    }
}
