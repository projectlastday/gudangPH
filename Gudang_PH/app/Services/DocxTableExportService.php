<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocxTableExportService
{
    public function download(string $title, array $headers, array $rows, string $filename, array $meta = []): \Symfony\Component\HttpFoundation\Response
    {
        $phpWord = new PhpWord();
        $section = $phpWord->addSection([
            'marginTop' => 800,
            'marginBottom' => 800,
            'marginLeft' => 800,
            'marginRight' => 800,
        ]);

        $section->addText($title, ['bold' => true, 'size' => 18]);

        foreach ($meta as $label => $value) {
            if ($value === null || trim((string) $value) === '') {
                continue;
            }

            $section->addText($label . ': ' . $value, ['size' => 10, 'color' => '475569']);
        }

        $section->addText('Tanggal export: ' . now()->timezone(config('app.timezone'))->format('d/m/Y H:i'), ['size' => 10, 'color' => '475569']);
        $section->addTextBreak(1);

        $table = $section->addTable([
            'borderSize' => 6,
            'borderColor' => 'D1D5DB',
            'cellMargin' => 80,
            'width' => 100 * 50,
            'unit' => 'pct',
        ]);

        $table->addRow();
        foreach ($headers as $header) {
            $table->addCell(1800, ['bgColor' => 'E2E8F0'])->addText((string) $header, ['bold' => true]);
        }

        foreach ($rows as $row) {
            $table->addRow();
            foreach ($row as $cell) {
                $table->addCell(1800)->addText($cell === null || $cell === '' ? '-' : (string) $cell);
            }
        }

        $safeFilename = str_ends_with($filename, '.docx') ? $filename : $filename . '.docx';
        $directory = storage_path('app/exports');
        File::ensureDirectoryExists($directory);
        $path = $directory . DIRECTORY_SEPARATOR . $safeFilename;

        IOFactory::createWriter($phpWord, 'Word2007')->save($path);

        return response()->download($path, $safeFilename)->deleteFileAfterSend(true);
    }
}
