<?php

declare(strict_types=1);

namespace Nids;

/** Every analysis is one JSON file. In Docker the directory is a named volume. */
final class AnalysisStore
{
    public function __construct(private readonly string $dir)
    {
    }

    /** @param array<string, mixed> $analysis */
    public function save(array $analysis): void
    {
        if (!is_dir($this->dir) && !@mkdir($this->dir, 0775, true) && !is_dir($this->dir)) {
            throw new \RuntimeException("Cannot create {$this->dir}");
        }
        $path = "{$this->dir}/{$analysis['id']}.json";
        $json = json_encode($analysis, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        // Write to a temporary name first, so a reader never sees half a file.
        if (@file_put_contents("$path.tmp", $json) === false || !rename("$path.tmp", $path)) {
            throw new \RuntimeException("Cannot write $path");
        }
    }

    /** @return array<string, mixed>|null */
    public function find(string $id): ?array
    {
        // Only ids this API generates are accepted, which also rules out paths such as ../
        if (!preg_match('/\A[0-9a-f]{32}\z/', $id) || !is_file("{$this->dir}/$id.json")) {
            return null;
        }

        return $this->read("{$this->dir}/$id.json");
    }

    /** @return list<array<string, mixed>> short summaries, newest first */
    public function history(): array
    {
        $items = [];
        foreach (glob("{$this->dir}/*.json") ?: [] as $path) {
            $a = $this->read($path);
            if ($a === null) {
                continue;
            }
            $s = $a['summary'];
            $items[] = [
                'id' => $a['id'],
                'filename' => $a['filename'],
                'created_at' => $a['created_at'],
                'status' => $a['status'],
                'total_records' => $s['total_records'],
                'benign' => $s['binary']['benign'],
                'malicious' => $s['binary']['attack'],
                'review' => $s['decision_counts']['UNCERTAIN_REVIEW'],
                'category_counts' => $s['category_counts'],
                'most_frequent_attack' => $s['most_frequent_attack'],
            ];
        }
        usort($items, static fn (array $a, array $b): int => $b['created_at'] <=> $a['created_at']);

        return $items;
    }

    /** @return array<string, mixed>|null */
    private function read(string $path): ?array
    {
        $data = json_decode((string) @file_get_contents($path), true);

        return is_array($data) ? $data : null;
    }
}
