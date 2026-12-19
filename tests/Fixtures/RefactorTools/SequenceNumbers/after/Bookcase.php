<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\SequenceNumbers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Engine\Domains\Attributes\SequenceNumber;

/**
 * A model that takes its number from the highest one by hand; the width it is given as it is is left.
 */
#[SequenceNumber('number')]
final class Bookcase extends Model
{
    public static function create(int $width): self
    {
        $bookcase = new self();
        $bookcase->width = $width;

        $bookcase->save();

        return $bookcase;
    }

    public function shelves(): HasMany
    {
        return $this->hasMany(Shelf::class);
    }

    public function brackets(): HasMany
    {
        return $this->hasMany(Bracket::class);
    }
}
