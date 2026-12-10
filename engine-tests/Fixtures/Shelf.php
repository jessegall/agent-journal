<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Domains\RootModel;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A root of the engine's test domain.
 *
 * @property string $id
 * @property string $label
 */
#[Table('engine_shelves')]
final class Shelf extends RootModel
{
    public static function create(string $label): self
    {
        $shelf = new self();
        $shelf->label = $label;
        $shelf->save();
        $shelf->raise(new ShelfStocked($shelf->id));

        return $shelf;
    }

    public function asResource(): ShelfResource
    {
        return new ShelfResource($this->id, $this->label);
    }

    /**
     * @return HasMany<Book, $this>
     */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }
}
