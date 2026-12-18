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
    // ----------[ Mutations ]----------

    public function empty(): void
    {
        $this->save();
    }

    // ----------[ Predicates ]----------

    public function isOpen(): bool
    {
        return true;
    }

    public function isFull(): bool
    {
        return false;
    }

    // ----------[ Getters ]----------

    public function label(string $prefix): string
    {
        return $prefix;
    }

    /**
     * @return list<string>
     */
    public function words(string $text): array
    {
        return explode(' ', $text);
    }
}
