<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A model whose old records are pruned: its prunable() query names them, and pruneAll() deletes them. Laravel's
 * Prunable or MassPrunable trait gives the model pruneAll().
 *
 * @deprecated
 */
interface Prunable
{
    /**
     * The records that are due to go.
     *
     * @return Builder<covariant Model>
     */
    public function prunable();

    /**
     * Deletes every record the model's prunable() query names, a chunk at a time.
     *
     * @return int how many records it deleted
     */
    public function pruneAll(int $chunkSize = 1000);
}
