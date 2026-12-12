<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use UnexpectedValueException;

/**
 * Seeds the shell's calibrated segment shapes from the gzipped file the journal ships: labelled shapes with their
 * vectors, and unlabelled shapes with their nearest labelled shape.
 */
final class ShapeEmbeddingSeeder extends Seeder
{
    private const string SHAPES = 'shell/shape-embeddings.jsonl.gz';

    private const int RECORDS_PER_INSERT = 1000;

    /**
     * The largest value an int8 vector number holds, which stands for 1.
     */
    private const int INT8_SCALE = 127;

    /**
     * Writes every shape of the file, replacing a stored shape of the same text.
     */
    public function run(Filesystem $files): void
    {
        $lines = explode("\n", trim((string) gzdecode($files->get(resource_path(self::SHAPES)))));

        foreach (array_chunk($lines, self::RECORDS_PER_INSERT) as $chunk) {
            $records = array_map($this->recordOf(...), $chunk);
            DB::table('shell_dynamic_shape_embeddings')->upsert(
                $records,
                ['shape'],
                ['program', 'actions', 'vector', 'nearest_shape', 'nearest_similarity', 'updated_at'],
            );
        }
    }

    /**
     * The table record of one line of the file.
     *
     * @return array<string, mixed>
     */
    private function recordOf(string $line): array
    {
        $shape = json_decode($line, true);
        $now = now();

        return [
            'id' => (string) Str::ulid(),
            'shape' => $shape['shape'],
            'program' => $shape['program'],
            'actions' => isset($shape['actions']) ? json_encode($shape['actions']) : null,
            'vector' => isset($shape['vector']) ? $this->vectorOf($shape['vector']) : null,
            'nearest_shape' => $shape['nearest'] ?? null,
            'nearest_similarity' => $shape['similarity'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    /**
     * A Postgres array of the numbers an int8 vector in base64 holds.
     */
    private function vectorOf(string $encoded): string
    {
        $numbers = unpack('c*', (string) base64_decode($encoded));

        if ($numbers === false) {
            throw new UnexpectedValueException("The shipped shape vector {$encoded} is no int8 vector.");
        }

        $scaled = array_map(fn (int $number) => $number / self::INT8_SCALE, $numbers);

        return '{'.implode(',', $scaled).'}';
    }
}
