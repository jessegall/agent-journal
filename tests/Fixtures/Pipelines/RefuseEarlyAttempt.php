<?php

declare(strict_types=1);

namespace Tests\Fixtures\Pipelines;

use App\Deprecated\Bus\Contracts\Pipe;
use RuntimeException;

/**
 * A fixture pipe that refuses words of fewer than three, and lets three or more through as it was handed them.
 */
final readonly class RefuseEarlyAttempt implements Pipe
{
    public function handle(WordText $words): WordText
    {
        if (str_word_count($words->text) < 3) {
            throw new RuntimeException('too few words');
        }

        return $words;
    }
}
