<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\SequenceNumbers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A model placed after the highest place through a local it also writes in its label, so the tool leaves it for a hand
 * fix.
 */
final class Bracket extends Model
{
    public static function create(Bookcase $bookcase): self
    {
        $position = (int) $bookcase->brackets()->max('position') + 1;

        $bracket = new self();

        $bracket->bookcase_id = $bookcase->id;
        $bracket->position = $position;
        $bracket->label = "Bracket {$position}";

        $bracket->save();

        return $bracket;
    }

    public function bookcase(): BelongsTo
    {
        return $this->belongsTo(Bookcase::class);
    }
}
