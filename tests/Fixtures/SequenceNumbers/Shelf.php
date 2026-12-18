<?php

declare(strict_types=1);

namespace Tests\Fixtures\SequenceNumbers;

use App\Engine\Domains\ChildModel;
use App\Engine\Domains\NumberAllocator;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A child model numbered among the shelves of its root bookcase and placed after the highest place through a local,
 * both by hand; the highest width it copies without adding one is left.
 */
final class Shelf extends ChildModel
{
    public static function create(Bookcase $bookcase): self
    {
        $place = (int) $bookcase->shelves()->max('place') + 1;

        $shelf = new self();

        $shelf->bookcase_id = $bookcase->id;
        $shelf->number = NumberAllocator::nextAmong($bookcase->shelves());
        $shelf->place = $place;
        $shelf->width = $bookcase->shelves()->max('width');

        $shelf->save();

        return $shelf;
    }

    public function root(): BelongsTo
    {
        return $this->belongsTo(Bookcase::class);
    }

    public function asResource(): \Spatie\LaravelData\Resource
    {
        return ShelfResource::from($this);
    }
}
