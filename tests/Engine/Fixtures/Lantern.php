<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A lantern that is never stored, whose questions its resource reads.
 *
 * @property string $label
 */
final class Lantern extends Model
{
    /**
     * {@inheritDoc}
     */
    protected $guarded = [];

    // ----------[ Relations ]----------

    /**
     * The wicks the lantern burns.
     *
     * @return HasMany<Book, $this>
     */
    public function wicks(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the lantern burns.
     */
    public function isLit(): bool
    {
        return $this->label === 'burning';
    }

    /**
     * Whether a lantern of this label burns as bright as the one given.
     */
    public function isBrighterThan(self $other): bool
    {
        return $this->label > $other->label;
    }
}
