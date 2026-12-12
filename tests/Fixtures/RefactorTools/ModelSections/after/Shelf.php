<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ModelSections;

use Illuminate\Database\Eloquent\Model;

/**
 * A model whose Predicates section holds an answer that is no yes or no, whose Transformers section holds one, and
 * whose Answers section holds an answer that gives an object.
 */
final class Shelf extends Model
{
    // ----------[ Predicates ]----------

    public function isOpen(): bool
    {
        return true;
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
