<?php

declare(strict_types=1);

namespace Tests\Fixtures\Pipelines;

use App\Bus\Contracts\Pipe;
use RuntimeException;

/**
 * A fixture pipe that refuses every attempt but the third, which it lets through as the words it was handed.
 */
final readonly class RefuseEarlyAttempt implements Pipe
{
    public function handle(Words $words): Words
    {
        if ($words->text !== 'attempt 3') {
            throw new RuntimeException("{$words->text} refused");
        }

        return $words;
    }
}
