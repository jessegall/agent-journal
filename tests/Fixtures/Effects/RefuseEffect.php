<?php

declare(strict_types=1);

namespace Tests\Fixtures\Effects;

use App\Bus\Contracts\Pipe;
use RuntimeException;

final class RefuseEffect implements Pipe
{
    public function handle(EffectHistory $history): never
    {
        throw new RuntimeException($history->name);
    }
}
