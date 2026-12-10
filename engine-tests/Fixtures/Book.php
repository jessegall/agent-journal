<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Domains\ChildModel;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\LaravelData\Data;

/**
 * A child of the engine's test domain, under its shelf.
 *
 * @property string $id
 * @property string $shelf_id
 * @property string $title
 */
#[Table('engine_books')]
final class Book extends ChildModel
{
    public static function create(Shelf $shelf, string $title): self
    {
        $book = new self();
        $book->shelf_id = $shelf->id;
        $book->title = $title;
        $book->save();

        return $book;
    }

    public function asResource(): Data
    {
        return new ShelfData($this->id, $this->title);
    }

    /**
     * @return BelongsTo<Shelf, $this>
     */
    public function root(): BelongsTo
    {
        return $this->belongsTo(Shelf::class, 'shelf_id');
    }
}
