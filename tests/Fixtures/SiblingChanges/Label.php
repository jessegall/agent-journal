<?php

declare(strict_types=1);

namespace Tests\Fixtures\SiblingChanges;

use App\Engine\Domains\ChildModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A label of the shelf, stuck on a book.
 */
final class Label extends ChildModel
{
    public function root(): BelongsTo
    {
        return $this->belongsTo(Shelf::class);
    }

    public function stickOn(Book $book): void
    {
        $this->book_id = $book->id;
        $this->save();
    }

    public function asResource(): \Spatie\LaravelData\Resource
    {
        return LabelResource::from($this);
    }
}
