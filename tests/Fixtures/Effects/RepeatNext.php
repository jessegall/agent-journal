<?php

declare(strict_types=1);

namespace Tests\Fixtures\Effects;

use App\Bus\Contracts\Pipe;
use Closure;

final class RepeatNext implements Pipe
{
    /** @param Closure(EffectHistory): EffectHistory $next */
    public function handle(EffectHistory $history, Closure $next): EffectHistory
    {
        $next($history);

        return $next($history);
    }
}
