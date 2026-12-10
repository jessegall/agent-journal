<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipelines\Support;

use App\Deprecated\Bus\Contracts\Pipable;
use ArrayObject;
use Closure;
use App\Deprecated\Bus\Pipelines\Support\Step;

/**
 * The pipe or pipeline a resolver names for each value.
 *
 * @deprecated
 */
final readonly class ResolverStep extends Step
{
    public function __construct(private Closure $resolve) {}

    public function run(Closure $sequence): Closure
    {
        $resolve = $this->resolve;

        $sequences = new ArrayObject();

        // Each chosen class is chained once per run and kept, so a resolver asked for every token builds nothing new.
        return fn (object $carried, Closure $next): object => self::runSelected($resolve, $sequence, $sequences, $carried, $next);
    }

    public function carriesOn(array $carried, Closure $follow): array
    {
        return ['mixed'];
    }

    /**
     * Runs the value through the sequence of the class the resolver chooses for it, built the first time it is chosen.
     *
     * @param  ArrayObject<string, Closure>  $sequences
     */
    private static function runSelected(
        Closure $resolve,
        Closure $sequence,
        ArrayObject $sequences,
        object $carried,
        Closure $next,
    ): object {
        /**
         * @var class-string<Pipable> $selected
         */
        $selected = $resolve($carried);
        $sequences[$selected] ??= $sequence([$selected]);

        return $sequences[$selected]($carried, $next);
    }
}
