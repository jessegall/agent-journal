<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipelines\Support;

use App\Deprecated\Bus\Contracts\Pipable;
use Closure;
use App\Deprecated\Bus\Pipelines\Support\Step;

/**
 * Steps run round after round while a condition holds for the value.
 *
 * @deprecated
 */
final readonly class RepeatedStep extends Step
{
    /**
     * @param  list<class-string<Pipable>|Step>  $steps
     */
    public function __construct(private array $steps, private Closure $while) {}

    public function run(Closure $sequence): Closure
    {
        $round = $sequence($this->steps);
        $while = $this->while;

        return fn (object $carried, Closure $next) => $this->roundsWhile($carried, $next, $round, $while);
    }

    public function carriesOn(array $carried, Closure $follow): array
    {
        $unique = array_unique([...$carried, ...$follow($this->steps, $carried)]);

        return array_values($unique);
    }

    /**
     * @param  Closure(object, Closure(object): object): object  $round
     */
    private function roundsWhile(object $carried, Closure $next, Closure $round, Closure $while): object
    {
        $value = $carried;

        while ($while($value)) {
            $value = $round($value, fn (object $roundEnd) => $roundEnd);
        }

        return $next($value);
    }
}
