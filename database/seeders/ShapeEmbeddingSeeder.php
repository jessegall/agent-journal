<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seeds the shell's labelled segment shapes with their embedding vectors, from the file the journal ships.
 */
final class ShapeEmbeddingSeeder extends Seeder
{
    private const string SHAPES = 'shell/shape-embeddings.json';

    /**
     * Writes every labelled shape of the file, replacing a stored shape of the same text.
     */
    public function run(Filesystem $files): void
    {
        foreach ($files->json(resource_path(self::SHAPES)) as $shape) {
            $vector = '{'.implode(',', $shape['vector']).'}';
            $actions = json_encode($shape['actions']);
            DB::statement(
                'insert into shell_dynamic_shape_embeddings (id, shape, program, actions, vector, created_at, updated_at) values (?, ?, ?, ?::jsonb, ?::real[], now(), now())
                on conflict (shape) do update set program = excluded.program, actions = excluded.actions, vector = excluded.vector, updated_at = now()',
                [(string) Str::ulid(), $shape['shape'], $shape['program'], $actions, $vector],
            );
        }
    }
}
