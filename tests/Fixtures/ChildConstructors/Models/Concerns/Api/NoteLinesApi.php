<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildConstructors\Models\Concerns\Api;

use Tests\Fixtures\ChildConstructors\Models\NoteLine;

/**
 * The generated relation API of a note's lines, which may make a line.
 */
trait NoteLinesApi
{
    public function createNoteLine(string $text): NoteLine
    {
        return NoteLine::create($this, $text);
    }
}
