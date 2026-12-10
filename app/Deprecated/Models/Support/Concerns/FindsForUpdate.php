<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Concerns;

use App\Deprecated\Projects\Exceptions\ModelMissing;

/**
 * Finds one row by its key, locked for a change, within what the global scopes let the current actor see; a row that
 * is missing or hidden throws ModelMissing, which the bus answers as an unavailable record.
 *
 * @deprecated
 */
trait FindsForUpdate
{
    /**
     * @throws ModelMissing
     */
    public static function ownedForUpdate(string $id): static
    {
        return static::locked()->whereKey($id)->firstOr(
            ModelMissing::throwing()->for(static::class, $id),
        );
    }
}
