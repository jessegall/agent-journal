<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipelines\Support;

use App\Deprecated\Bus\Contracts\Pipable;
use Closure;
use App\Deprecated\Bus\Pipelines\Support\Step;

/**
 * One of two steps, picked for each value by a condition: the first when it holds, the second when it does not.
 *
 * @deprecated
 */
final readonly class ConditionalStep extends Step
{
    /**
     * @param  list<class-string<Pipable>|Step>  $then
     * @param  list<class-string<Pipable>|Step>  $else  none lets the value go on as it came
     */
    public function __construct(private Closure $condition, private array $then, private array $else = []) {}

    public function run(Closure $sequence): Closure
    {
        $condition = $this->condition;
        $then = $sequence($this->then);
        $else = $sequence($this->else);

        return fn (object $carried, Closure $next): object => self::selected($condition, $then, $else, $carried, $next);
    }

    public function carriesOn(array $carried, Closure $follow): array
    {
        $then = $follow($this->then, $carried);
        $otherwise = $follow($this->else, $carried);
        $unique = array_unique([...$then, ...$otherwise]);

        return array_values($unique);
    }

    /**
     * The value carried through the steps the condition chooses for it.
     */
    private static function selected(
        Closure $condition,
        Closure $then,
        Closure $else,
        object $carried,
        Closure $next,
    ): object {
        if ($condition($carried)) {
            return $then($carried, $next);
        }

        return $else($carried, $next);
    }
}
