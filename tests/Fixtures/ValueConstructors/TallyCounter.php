<?php

declare(strict_types=1);

namespace Tests\Fixtures\ValueConstructors;

use Tests\Fixtures\ValueConstructors\Data\Tally;

/**
 * Builds tallies outside the tally: the methods that build one from their parameters with new or ::from are found; a
 * call of the tally's named constructor, a tally made of nothing or of one value, a tally built inline but not returned and
 * the counter handing out its own count are not.
 */
final class TallyCounter
{
    private int $count = 1;

    public function built(int $count): Tally
    {
        return new Tally($count);
    }

    public function filled(int $count): Tally
    {
        return Tally::from(['count' => $count]);
    }

    public function madeByItsConstructor(int $count): Tally
    {
        return Tally::of($count);
    }

    public function empty(): Tally
    {
        return new Tally();
    }

    public function madeOfOneValue(string $text): Tally
    {
        return Tally::from(trim($text));
    }

    public function madeOfOneLocal(string $text): Tally
    {
        $trimmed = trim($text);

        return Tally::from($trimmed);
    }

    public function countedTally(): Tally
    {
        return new Tally($this->count);
    }

    public function countOf(int $count): int
    {
        $tally = new Tally($count);

        return $tally->count;
    }
}
