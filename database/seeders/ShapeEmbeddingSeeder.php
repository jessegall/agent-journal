<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Engine\Shell\Classifying\ClassificationConnectionResolver;
use Illuminate\Database\Seeder;
use Illuminate\Filesystem\Filesystem;
use UnexpectedValueException;

/**
 * Seeds the shell's classification database with the vector of every labelled segment shape, from the gzipped file
 * the journal ships.
 */
final class ShapeEmbeddingSeeder extends Seeder
{
    public const string FILE = 'shell/shape-embeddings.jsonl.gz';

    private const int RECORDS_PER_INSERT = 1000;

    /**
     * The largest value an int8 vector number holds, which stands for 1.
     */
    private const int INT8_SCALE = 127;

    public function __construct(
        private readonly Filesystem $files,
        private readonly ClassificationConnectionResolver $connections,
    ) {}

    /**
     * Writes every shape and its vector into the emptied table.
     */
    public function run(): void
    {
        $lines = explode("\n", trim((string) gzdecode($this->files->get(resource_path(self::FILE)))));
        $table = $this->connections->connection()->table('shell_dynamic_shape_embeddings');

        foreach (array_chunk($lines, self::RECORDS_PER_INSERT) as $chunk) {
            $records = array_map($this->recordOf(...), $chunk);

            $table->insert($records);
        }
    }

    /**
     * The table record of one line of the file.
     *
     * @param  string  $line
     * @return array{shape: string, vector: string}
     */
    private function recordOf(string $line): array
    {
        $shape = json_decode($line, true);

        return [
            'shape' => $shape['shape'],
            'vector' => $this->vectorOf($shape['vector']),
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
