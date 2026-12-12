<?php

declare(strict_types=1);

namespace App\Models\Support;

use Illuminate\Database\ConnectionInterface;

/**
 * Writes the parts of the shell's shape table that the schema builder cannot say: its vector column and the
 * function that finds the nearest labelled shape.
 */
final readonly class ShapeEmbeddingSchemaBuilder
{
    public function __construct(private ConnectionInterface $connection) {}

    /**
     * Adds the vector column and the nearest shape function.
     */
    public function create(): void
    {
        $this->connection->statement('alter table shell_dynamic_shape_embeddings add column vector real[]');
        $this->drop();
        $this->connection->statement(<<<'SQL'
            create function shell_nearest_shape(asked_shape text)
            returns table (shape text, program text, actions text, similarity double precision)
            language sql stable
            as $$
                select labelled.shape, labelled.program,
                    array_to_string(array(select jsonb_array_elements_text(labelled.actions)), ',') as actions,
                    case
                        when labelled.shape = asked.shape then 1.0
                        else (select sum(pair.a * pair.b) from unnest(labelled.vector, asked.vector) as pair (a, b))
                    end as similarity
                from shell_dynamic_shape_embeddings as asked
                join shell_dynamic_shape_embeddings as labelled on labelled.actions is not null
                where asked.shape = asked_shape
                order by similarity desc nulls last
                limit 1
            $$
            SQL);
    }

    /**
     * Drops the nearest shape function.
     */
    public function drop(): void
    {
        $this->connection->statement('drop function if exists shell_nearest_shape(text)');
    }
}
