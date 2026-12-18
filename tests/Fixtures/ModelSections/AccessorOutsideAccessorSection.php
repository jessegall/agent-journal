<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelSections;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * A model whose accessor sits under Getters, and whose Accessors section holds a method that is no accessor.
 */
final class AccessorOutsideAccessorSection extends Model
{
    // ----------[ Accessors ]----------

    public function isDone(): bool
    {
        return true;
    }

    // ----------[ Getters ]----------

    /**
     * @return Attribute<int, never>
     */
    protected function progress(): Attribute
    {
        return Attribute::get(fn (): int => 3);
    }
}
