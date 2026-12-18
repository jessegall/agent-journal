<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelSections;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * A model whose predicate, transformer, calculation and accessor each sit in their own section.
 */
final class AccessorInAccessorSection extends Model
{
    // ----------[ Accessors ]----------

    /**
     * @return Attribute<int, never>
     */
    protected function progress(): Attribute
    {
        return Attribute::get(fn (): int => 3);
    }

    // ----------[ Predicates ]----------

    public function isDone(): bool
    {
        return true;
    }

    // ----------[ Getters ]----------

    /**
     * @return list<int>
     */
    public function steps(): array
    {
        return [1];
    }

    public function stepAt(int $index): int
    {
        return $index + 1;
    }
}
