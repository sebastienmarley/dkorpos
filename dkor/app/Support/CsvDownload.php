<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Téléchargement CSV pour Excel en français : UTF-8 avec BOM, séparateur « ; », virgule décimale (#176 : même format pour
 * tous les exports).
 */
class CsvDownload
{
    /**
     * @param  list<string>  $header
     * @param  array<int, list<string|int>>  $rows
     */
    public static function make(string $filename, array $header, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            fwrite($output, "\u{FEFF}");
            fputcsv($output, $header, ';', '"', '');

            foreach ($rows as $row) {
                fputcsv($output, $row, ';', '"', '');
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Montant en dollars avec la virgule décimale (ex. 1234,50).
     */
    public static function decimal(Money $amount): string
    {
        return str_replace('.', ',', $amount->toDecimal());
    }

    /**
     * Nombre à deux décimales avec la virgule décimale (ex. 37,50 heures).
     */
    public static function number(float $value): string
    {
        return number_format($value, 2, ',', '');
    }
}
