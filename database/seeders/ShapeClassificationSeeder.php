<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Engine\Shell\Classifying\ClassificationConnectionResolver;
use Illuminate\Database\Seeder;
use Illuminate\Filesystem\Filesystem;

/**
 * Seeds the shell's classification database with the corpus classifications the journal ships: each labelled shape
 * with its program and actions, and each calibrated shape with its nearest labelled shape and how similar it is.
 */
final class ShapeClassificationSeeder extends Seeder
{
    public const string FILE = 'shell/shape-classifications.jsonl.gz';

    private const int RECORDS_PER_INSERT = 1000;

    public function __construct(
        private readonly Filesystem $files,
        private readonly ClassificationConnectionResolver $connections,
    ) {}

    /**
     * Writes every classification into the emptied table.
     */
    public function run(): void
    {
        $lines = explode("\n", trim((string) gzdecode($this->files->get(resource_path(self::FILE)))));
        $table = $this->connections->connection()->table('shell_dynamic_shape_classifications');

        foreach (array_chunk($lines, self::RECORDS_PER_INSERT) as $chunk) {
            $records = array_map($this->recordOf(...), $chunk);

            $table->insert($records);
        }
    }

    /**
     * The table record of one line of the file.
     *
     * @param  string  $line
     * @return array<string, mixed>
     */
    private function recordOf(string $line): array
    {
        $shape = json_decode($line, true);
        $actions = isset($shape['actions']) ? implode(',', $shape['actions']) : null;

        return [
            'shape' => $shape['shape'],
            'program' => $shape['program'],
            'actions' => $actions,
            'nearest_shape' => $shape['nearest'] ?? null,
            'nearest_similarity' => $shape['similarity'] ?? null,
        ];
    }
}
