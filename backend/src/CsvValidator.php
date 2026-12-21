<?php

declare(strict_types=1);

namespace Nids;

/** Rejects bad uploads before they reach the ML service. */
final class CsvValidator
{
    /** @param list<string> $features column names the models need */
    public function __construct(public readonly array $features)
    {
    }

    public static function fromFile(string $path): self
    {
        return new self(json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR));
    }

    public function validate(string $path, string $filename): void
    {
        if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== 'csv') {
            throw new HttpException(400, 'Please upload a .csv file.');
        }
        $size = (int) @filesize($path);
        if ($size === 0) {
            throw new HttpException(400, 'The uploaded file is empty.');
        }
        if ($size > Config::MAX_UPLOAD_MB * 1024 * 1024) {
            throw new HttpException(413, 'The file is larger than ' . Config::MAX_UPLOAD_MB . ' MB.');
        }

        $handle = fopen($path, 'rb');
        $header = fgetcsv($handle, null, ',', '"', '');
        $firstRow = fgetcsv($handle, null, ',', '"', '');
        fclose($handle);

        $columns = array_map(
            static fn (?string $name): string => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $name)),
            $header ?: [],
        );
        $missing = array_values(array_diff($this->features, $columns));
        if ($missing !== []) {
            throw new HttpException(400, sprintf(
                'The CSV is missing %d of the %d required feature columns: %s',
                count($missing),
                count($this->features),
                implode(', ', $missing),
            ));
        }
        if ($firstRow === false) {
            throw new HttpException(400, 'The CSV file contains no data rows.');
        }
    }
}
