<?php

declare(strict_types=1);

namespace Tests\Fixtures\Pipelines;

use App\Deprecated\Bus\Contracts\Pipe;

/**
 * A fixture pipe that counts an empty text as nothing at all.
 */
final readonly class CountNothing implements Pipe
{
    public function handle(WordText $words): Counted
    {
        return new Counted(-1);
    }
}
