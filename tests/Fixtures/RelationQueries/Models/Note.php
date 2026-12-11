<?php

declare(strict_types=1);

namespace Tests\Fixtures\RelationQueries\Models;

use App\Deprecated\Models\Support\Contracts\RootModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A root model whose own method may query its relation.
 */
final class Note extends Model implements RootModel
{
    /**
     * @return HasMany<NoteLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(NoteLine::class);
    }

    public function countLongLines(): int
    {
        return $this->lines()->where('length', '>', 80)->count();
    }
}
