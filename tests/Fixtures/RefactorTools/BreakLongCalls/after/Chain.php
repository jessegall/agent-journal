<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BreakLongCalls;

use App\Http\Data\RecordReaderData;

/**
 * A reader built on one long line.
 */
final class Chain
{
    /**
     * The reader of a shelf with its number, its owner and its place.
     */
    public function reader(string $title, int $number, string $owner): RecordReaderData
    {
        $reader = RecordReaderData::titled($title)
            ->withMeta("Shelf {$number}")
            ->withField('Owner', $owner)
            ->withField('Room', 'Hall');

        return $reader;
    }
}
