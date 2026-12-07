<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildConstructors\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A child model: only its own class and its parent's generated relation API may make it.
 */
final class NoteLine extends Model
{
    public static function create(Note $note, string $text): self
    {
        $line = new self();
        $line->setAttribute('note_id', $note->getKey());
        $line->setAttribute('text', $text);
        $line->save();

        return $line;
    }

    public static function lengthOf(string $text): int
    {
        return strlen($text);
    }
}
