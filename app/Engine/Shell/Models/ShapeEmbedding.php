<?php

declare(strict_types=1);

namespace App\Engine\Shell\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Shell\Resources\ShapeEmbeddingResource;

/**
 * A segment shape the shell has seen, with its embedding vector and, once known, the actions it is labelled with.
 *
 * @property string $shape
 * @property string $program
 * @property list<string>|null $actions
 */
final class ShapeEmbedding extends RootModel
{
    protected $table = 'shell_dynamic_shape_embeddings';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'actions' => 'array',
        ];
    }

    // ----------[ Getters ]----------

    public function asResource(): ShapeEmbeddingResource
    {
        return ShapeEmbeddingResource::from($this);
    }
}
