<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelReads\Models;

use App\Deprecated\Models\Support\Contracts\RootModel;
use Illuminate\Database\Eloquent\Model;

/**
 * A root model with a static read, which the check finds, and a constructor, which it leaves alone.
 */
final class Note extends Model implements RootModel
{
    public static function write(string $text): self
    {
        $note = new self();
        $note->setAttribute('text', $text);
        $note->save();

        return $note;
    }

    public static function findNewest(): self|null
    {
        return self::query()->latest()->first();
    }
}
