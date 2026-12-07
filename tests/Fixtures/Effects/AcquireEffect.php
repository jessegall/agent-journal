<?php

declare(strict_types=1);

namespace Tests\Fixtures\Effects;

use App\Bus\Attributes\Yields;
use App\Bus\Contracts\GeneratorPipe;
use App\Bus\Effects\Exceptions\RolledBack;
use Generator;

#[Yields(EffectHistory::class)]
final class AcquireEffect implements GeneratorPipe
{
    /** @return Generator<int, EffectHistory, mixed, void> */
    public function handle(EffectHistory $history): Generator
    {
        $id = (string) count($history->events);
        $history->record('acquire', $id);

        try {
            yield $history;
        } catch (RolledBack) {
            $history->record('release', $id);

            return;
        }

        $history->record('commit', $id);
    }
}
