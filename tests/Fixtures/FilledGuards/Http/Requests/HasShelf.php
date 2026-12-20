<?php

declare(strict_types=1);

namespace Tests\Fixtures\FilledGuards\Http\Requests;

/**
 * A part requests share, which guards optional input itself.
 */
trait HasShelf
{
    /**
     * The shelf asked for, or the first one.
     */
    public function shelf(): string
    {
        return $this->filled('shelf') ? $this->string('shelf')->toString() : 'first';
    }
}
