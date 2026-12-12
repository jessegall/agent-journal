<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\RootModel;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

/**
 * A root of the engine's test domain.
 *
 * @property string $id
 * @property string $label
 */
#[Table('engine_boxes')]
final class Box extends RootModel
{
    // ----------[ Constructors ]----------

    public static function create(string $label): self
    {
        $box = new self();
        $box->label = $label;
        $box->save();
        $box->raise(new BoxStocked($box->id));

        return $box;
    }

    // ----------[ Getters ]----------

    #[Override]
    public function asResource(): BoxResource
    {
        return new BoxResource($this->id, $this->label);
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<Book, $this>
     */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }
}
