<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\SequenceNumbers;

use App\Engine\Domains\ChildModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Engine\Domains\Attributes\SequenceNumber;

/**
 * A child model numbered among the shelves of its root bookcase and placed after the highest place through a local,
 * both by hand; the highest width it copies without adding one is left.
 */
#[SequenceNumber('number')]
#[SequenceNumber('place')]
final class Shelf extends ChildModel
{
    public static function create(Bookcase $bookcase): self
    {
        $shelf = new self();

        $shelf->bookcase_id = $bookcase->id;
        $shelf->width = $bookcase->shelves()->max('width');

        $shelf->save();

        return $shelf;
    }

    public function root(): BelongsTo
    {
        return $this->belongsTo(Bookcase::class);
    }
}
