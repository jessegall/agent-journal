<?php

declare(strict_types=1);

namespace Tests\Fixtures\Effects;

use App\Bus\Contracts\Pipe;
use Closure;
use RuntimeException;

final class IgnoreDownstreamFailure implements Pipe
{
    /** @param Closure(EffectHistory): EffectHistory $next */
    public function handle(EffectHistory $history, Closure $next): EffectHistory
    {
        try {
            return $next($history);
        } catch (RuntimeException) {
            return $history;
        }
    }
}
