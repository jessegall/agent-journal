<?php

declare(strict_types=1);

namespace App\Engine\Shell\Comparing;

use App\Engine\Shell\Comparing\Data\LineReadingData;
use App\Engine\Shell\Enums\ReadingCount;
use Illuminate\Contracts\Cache\Repository;

/**
 * Counts the commands that PHP and the program for hooks both read, how many they read otherwise and how long each took.
 */
final readonly class ReadingCounter
{
    /**
     * The start of the key of each count.
     */
    private const string KEY = 'shell-readings:';

    public function __construct(private Repository $cache) {}

    /**
     * Counts a command that both read, with how long each of them took.
     */
    public function countCompared(LineReadingData $php, LineReadingData $program, bool $isDifferent): void
    {
        $this->add(ReadingCount::Compared, 1);
        $this->add(ReadingCount::Different, (int) $isDifferent);
        $this->add(ReadingCount::PhpMicroseconds, $php->microseconds);
        $this->add(ReadingCount::ProgramMicroseconds, $program->microseconds);
    }

    /**
     * The count since the comparing began.
     */
    public function valueOf(ReadingCount $count): int
    {
        return (int) $this->cache->get(self::keyOf($count), 0);
    }

    /**
     * Adds to the count, which is kept until the cache is emptied.
     */
    private function add(ReadingCount $count, int $amount): void
    {
        $this->cache->increment(self::keyOf($count), $amount);
    }

    /**
     * The key of the count.
     */
    private static function keyOf(ReadingCount $count): string
    {
        return self::KEY.$count->value;
    }
}
