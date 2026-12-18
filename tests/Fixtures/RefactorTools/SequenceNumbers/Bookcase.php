<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\SequenceNumbers;

use App\Engine\Domains\NumberAllocator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A model that takes its number from its sequence by hand; the width it is given as it is is left.
 */
final class Bookcase extends Model
{
    public static function create(int $width): self
    {
        $bookcase = new self();

        $bookcase->number = NumberAllocator::of(self::class)->next();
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
