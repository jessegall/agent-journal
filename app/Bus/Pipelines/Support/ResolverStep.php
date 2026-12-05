<?php

declare(strict_types=1);

namespace App\Bus\Pipelines\Support;

use App\Bus\Contracts\Pipable;
use Closure;

/**
 * The pipe or pipeline a resolver names for each value.
 */
final readonly class ResolverStep extends Step
{
    public function __construct(private Closure $resolve) {}

    public function run(Closure $sequence): Closure
    {
        $resolve = $this->resolve;

        $sequences = [];

        // Each chosen class is chained once per run and kept, so a resolver asked for every token builds nothing new.
        return function (object $carried, Closure $next) use ($resolve, $sequence, &$sequences): object {
            /**
             * @var class-string<Pipable> $chosen
             */
            $chosen = $resolve($carried);
            $sequences[$chosen] ??= $sequence([$chosen]);

            return $sequences[$chosen]($carried, $next);
        };
    }

    public function carriesOn(array $carried, Closure $follow): array
    {
        return ['mixed'];
    }
}
