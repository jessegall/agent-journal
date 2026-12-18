<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ModelSections;

use Illuminate\Database\Eloquent\Model;

/**
 * A model whose Predicates section holds an answer that is no yes or no, whose Getters section holds a yes or no,
 * and whose Mutations section holds a yes or no beside a change.
 */
final class Shelf extends Model
{
    // ----------[ Predicates ]----------

    public function label(string $prefix): string
    {
        return $prefix;
    }

    // ----------[ Getters ]----------

    public function isOpen(): bool
    {
        return true;
    }

    /**
     * @return list<string>
     */
    public function words(string $text): array
    {
        return explode(' ', $text);
    }

    // ----------[ Mutations ]----------

    public function isFull(): bool
    {
        return false;
    }

    public function empty(): void
    {
        $this->save();
    }
}
