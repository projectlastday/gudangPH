<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PdfTableExportService
{
    public function download(string $title, array $headers, array $rows, string $filename, array $meta = []): \Symfony\Component\HttpFoundation\Response
    {
        $safeFilename = str_ends_with($filename, '.pdf') ? $filename : $filename . '.pdf';

        $html = $this->buildHtml($title, $headers, $rows, $meta);

        return Pdf::loadHTML($html)
            ->setPaper('a4', 'landscape')
            ->download($safeFilename);
    }

    private function buildHtml(string $title, array $headers, array $rows, array $meta = []): string
    {
        $metaHtml = '';
        foreach ($meta as $label => $value) {
            if ($value === null || trim((string) $value) === '') {
                continue;
            }

            $metaHtml .= '<div><strong>' . e((string) $label) . ':</strong> ' . e((string) $value) . '</div>';
        }

        $headHtml = '';
        foreach ($headers as $header) {
            $headHtml .= '<th>' . e((string) $header) . '</th>';
        }

        $bodyHtml = '';
        foreach ($rows as $row) {
            $bodyHtml .= '<tr>';
            foreach ($row as $cell) {
                $bodyHtml .= '<td>' . e($cell === null || $cell === '' ? '-' : (string) $cell) . '</td>';
            }
            $bodyHtml .= '</tr>';
        }

        if ($bodyHtml === '') {
            $bodyHtml = '<tr><td colspan="' . count($headers) . '" class="empty">Tidak ada data.</td></tr>';
        }

        return '<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>' . e($title) . '</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 18px; margin: 0 0 8px; }
        .meta { margin-bottom: 12px; color: #475569; }
        .meta div { margin-bottom: 2px; }
        table { width: 100%; border-collapse: collapse; table-layout: auto; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 8px; vertical-align: top; word-wrap: break-word; }
        th { background: #e2e8f0; text-align: left; font-weight: bold; }
        .empty { text-align: center; color: #64748b; }
    </style>
</head>
<body>
    <h1>' . e($title) . '</h1>
    <div class="meta">' . $metaHtml . '<div><strong>Tanggal export:</strong> ' . e(now()->timezone(config('app.timezone'))->format('d/m/Y H:i')) . '</div></div>
    <table>
        <thead>
            <tr>' . $headHtml . '</tr>
        </thead>
        <tbody>' . $bodyHtml . '</tbody>
    </table>
</body>
</html>';
    }
}
