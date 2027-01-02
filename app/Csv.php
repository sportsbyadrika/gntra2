<?php
declare(strict_types=1);

namespace App;

/** Downloads and uploads of CSV files. */
final class Csv
{
    private const MAX_BYTES = 500 * 1024;

    /** @param iterable<array> $rows */
    public static function send(string $filename, array $header, iterable $rows): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // lets Excel read Malayalam correctly
        fputcsv($out, $header, ',', '"', '');
        foreach ($rows as $row) {
            // A leading = + - @ would run as a formula in Excel.
            fputcsv($out, array_map(static fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $row), ',', '"', '');
        }
        exit;
    }

    /**
     * Reads the uploaded file named "file".
     * @param array<string,string> $titles   column title in lower case => key
     * @param string[]             $required keys that must have a column
     * @param string               $expected column titles, as named in the message
     * @param string               $what     what the rows are, as named in the messages
     * @return array{0: array<int, array<string,string>>, 1: string[]} rows by line number, and problems
     */
    public static function read(array $titles, array $required, string $expected, int $limit, string $what): array
    {
        $file = $_FILES['file'] ?? null;
        if (!is_array($file) || !is_string($file['tmp_name'] ?? null) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return [[], ['Choose a CSV file.']];
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size'] > self::MAX_BYTES) {
            return [[], ['The file could not be uploaded. It must be smaller than 500 KB.']];
        }
        $text = (string) file_get_contents($file['tmp_name']);
        if (str_starts_with($text, 'PK')) {
            return [[], ['This is an Excel file. In Excel, choose Save As and select "CSV UTF-8 (Comma delimited)".']];
        }
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        if (!mb_check_encoding($text, 'UTF-8') || str_contains($text, "\0")) {
            return [[], ['The file has characters that cannot be read. Save it as "CSV UTF-8 (Comma delimited)".']];
        }

        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $first = strtok($text, "\n") ?: '';
        $separator = ',';
        foreach ([';', "\t"] as $s) {
            $separator = substr_count($first, $s) > substr_count($first, $separator) ? $s : $separator;
        }
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $text);
        rewind($handle);

        $columns = [];
        foreach (fgetcsv($handle, null, $separator, '"', '') ?: [] as $i => $title) {
            $key = $titles[mb_strtolower(trim((string) $title))] ?? null;
            if ($key !== null) {
                $columns[$key] ??= $i;
            }
        }
        if (array_diff($required, array_keys($columns))) {
            return [[], ["The first row must have the column titles $expected."]];
        }

        $rows = [];
        for ($line = 2; ($cells = fgetcsv($handle, null, $separator, '"', '')) !== false; $line++) {
            $row = [];
            foreach (array_unique($titles) as $key) {
                $row[$key] = trim((string) ($cells[$columns[$key] ?? -1] ?? ''));
            }
            if (implode('', $row) !== '') {
                $rows[$line] = $row;
            }
        }
        return match (true) {
            !$rows => [[], ["The file has no $what below the column titles."]],
            count($rows) > $limit => [[], ["The file has more than $limit $what. Split it into smaller files."]],
            default => [$rows, []],
        };
    }
}
