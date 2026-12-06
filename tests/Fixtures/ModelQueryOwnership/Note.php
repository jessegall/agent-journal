<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelQueryOwnership;

use Illuminate\Database\Eloquent\Model;

/**
 * A model with a static finder of its own, which the rule refuses wherever it is declared.
 */
final class Note extends Model
{
    public static function findByTitle(string $title): self
    {
        return new self(['title' => $title]);
    }

    public static function write(string $title): self
    {
        return new self(['title' => $title]);
    }
}
