<?php

namespace App\Service;

use App\Dto\ReportCriteria;
use App\Dto\TransactionFilter;
use App\Entity\User;
use App\Repository\AccountRepository;
use App\Repository\CategoryRepository;
use App\Repository\ShortcutRepository;
use App\Repository\TransactionRepository;
use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

/**
 * Construye reportes personalizables y los exporta a XLSX, CSV o PDF.
 * Los datos siempre se limitan al usuario autenticado.
 */
final readonly class ReportService
{
    public function __construct(
        private TransactionRepository $transactions,
        private AccountRepository $accounts,
        private CategoryRepository $categories,
        private ShortcutRepository $shortcuts,
        private FinanceSummaryService $summary,
    ) {
    }

    /**
     * @return array{title: string, headers: list<string>, rows: list<list<string>>}
     */
    public function build(User $user, ReportCriteria $criteria): array
    {
        $fieldLabels = $criteria->allowedFields();
        $fields = [];

        foreach ($criteria->fields as $field) {
            if (isset($fieldLabels[$field])) {
                $fields[] = $field;
            }
        }

        $headers = array_map(static fn (string $field): string => $fieldLabels[$field], $fields);
        $from = $this->dateBoundary($criteria->from, false);
        $to = $this->dateBoundary($criteria->to, true);

        $rows = match ($criteria->table) {
            'cuentas' => $this->accountRows($fields, $user),
            'categorias' => $this->categoryRows($fields, $user),
            'atajos' => $this->shortcutRows($fields, $user, $from, $to),
            default => $this->transactionRows($fields, $user, $from, $to),
        };

        return [
            'title' => 'Reporte FINANCE$ · '.$criteria->allowedTableName(),
            'headers' => $headers,
            'rows' => $rows,
        ];
    }

    public function export(User $user, ReportCriteria $criteria): Response
    {
        $report = $this->build($user, $criteria);

        return match ($criteria->format) {
            'csv' => $this->csvResponse($report, $criteria->table),
            'pdf' => $this->pdfResponse($report, $criteria->table),
            default => $this->xlsxResponse($report, $criteria->table),
        };
    }

    /**
     * @param list<string> $fields
     * @return list<list<string>>
     */
    private function transactionRows(array $fields, User $user, ?\DateTime $from, ?\DateTime $to): array
    {
        $rows = [];

        foreach ($this->transactions->findForUser($user, new TransactionFilter()) as $transaction) {
            if (null !== $from && $transaction->getFecha() < $from) {
                continue;
            }
            if (null !== $to && $transaction->getFecha() > $to) {
                continue;
            }

            $values = [
                'fecha' => $transaction->getFecha()?->format('d/m/Y H:i') ?? '',
                'tipo' => ucfirst((string) $transaction->getTipo()),
                'descripcion' => (string) $transaction->getDescripcion(),
                'monto' => $this->money((float) $transaction->getMonto()),
                'cuenta' => (string) $transaction->getAccount()?->getNombre(),
                'categoria' => (string) $transaction->getCategory()?->getNombre(),
                'uuid' => (string) $transaction->getUuidOffline(),
            ];

            $rows[] = $this->pick($fields, $values);
        }

        return $rows;
    }

    /**
     * @param list<string> $fields
     * @return list<list<string>>
     */
    private function accountRows(array $fields, User $user): array
    {
        $rows = [];

        foreach ($this->summary->forUser($user)['cuentas'] as $item) {
            $account = $item['entity'];
            $values = [
                'nombre' => (string) $account->getNombre(),
                'tipo' => ucfirst((string) $account->getTipo()),
                'moneda' => (string) $account->getMoneda(),
                'saldoInicial' => $this->money((float) $account->getSaldoInicial()),
                'saldoActual' => $this->money($item['saldoActual']),
                'movimientos' => (string) $item['movimientos'],
            ];

            $rows[] = $this->pick($fields, $values);
        }

        return $rows;
    }

    /**
     * @param list<string> $fields
     * @return list<list<string>>
     */
    private function categoryRows(array $fields, User $user): array
    {
        $rows = [];

        foreach ($this->categories->findByUserOrdered($user) as $category) {
            $values = [
                'nombre' => (string) $category->getNombre(),
                'tipo' => ucfirst((string) $category->getTipo()),
                'color' => (string) $category->getColorHex(),
                'icono' => (string) $category->getIcono(),
                'movimientos' => (string) $category->getTransactions()->count(),
            ];

            $rows[] = $this->pick($fields, $values);
        }

        return $rows;
    }

    /**
     * @param list<string> $fields
     * @return list<list<string>>
     */
    private function shortcutRows(array $fields, User $user, ?\DateTime $from, ?\DateTime $to): array
    {
        $rows = [];

        foreach ($this->shortcuts->findByUserOrdered($user) as $shortcut) {
            $createdAt = $shortcut->getCreatedAt();
            if (null !== $from && null !== $createdAt && $createdAt < $from) {
                continue;
            }
            if (null !== $to && null !== $createdAt && $createdAt > $to) {
                continue;
            }

            $values = [
                'nombre' => (string) $shortcut->getNombre(),
                'icono' => (string) $shortcut->getIcono(),
                'tipo' => ucfirst((string) $shortcut->getTipo()),
                'monto' => $this->money((float) $shortcut->getMonto()),
                'cuenta' => (string) $shortcut->getAccount()?->getNombre(),
                'categoria' => (string) $shortcut->getCategory()?->getNombre(),
                'descripcion' => (string) $shortcut->getDescripcion(),
                'creado' => $createdAt?->format('d/m/Y H:i') ?? '',
            ];

            $rows[] = $this->pick($fields, $values);
        }

        return $rows;
    }

    /**
     * @param list<string>       $fields
     * @param array<string, string> $values
     * @return list<string>
     */
    private function pick(array $fields, array $values): array
    {
        return array_map(static fn (string $field): string => $values[$field] ?? '', $fields);
    }

    private function dateBoundary(?\DateTimeInterface $date, bool $endOfDay): ?\DateTime
    {
        if (null === $date) {
            return null;
        }

        $value = $date->format('Y-m-d');

        return new \DateTime($endOfDay ? $value.' 23:59:59' : $value.' 00:00:00');
    }

    private function money(float $amount): string
    {
        return number_format($amount, 2, ',', '.');
    }

    /**
     * @param array{title: string, headers: list<string>, rows: list<list<string>>} $report
     */
    private function xlsxResponse(array $report, string $table): Response
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Reporte');
        $sheet->fromArray([$report['headers'], ...$report['rows']], null, 'A1', true);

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
    private function csvResponse(array $report, string $table): Response
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([$report['headers'], ...$report['rows']], null, 'A1', true);

        $writer = new Csv($spreadsheet);
        $writer->setDelimiter(';');
        $writer->setUseBOM(true);
        ob_start();
        $writer->save('php://output');
        $content = ob_get_clean();

        return $this->fileResponse(
            false === $content ? '' : $content,
            'text/csv; charset=UTF-8',
            $this->filename($table, 'csv'),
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
            body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111; }
            h1 { font-size: 16px; margin: 0 0 12px; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #bbb; padding: 5px; text-align: left; }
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
        return \sprintf('finance-%s-%s.%s', $table, (new \DateTimeImmutable())->format('Ymd-His'), $extension);
    }
}
