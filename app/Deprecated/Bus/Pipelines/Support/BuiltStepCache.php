<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipelines\Support;

use App\Deprecated\Bus\Contracts\Pipable;
use Closure;
use Illuminate\Container\Attributes\Scoped;

/**
 * The pipes and pipelines the pipeline runner built during the request in hand, each built once and kept until the
 * request ends, so a pipe may take services that hold that request.
 *
 * @deprecated
 */
#[Scoped]
final class BuiltStepCache
{
    /**
     * @var array<class-string<Pipable>, Closure(object, Closure(object): object): object>
     */
    private array $steps = [];

    /**
     * The step built for the class in this request, built now when it is the first time.
     *
     * @param  class-string<Pipable>  $class
     * @param  Closure(): (Closure(object, Closure(object): object): object)  $build
     * @return Closure(object, Closure(object): object): object
     */
    public function remember(string $class, Closure $build): Closure
    {
        return $this->steps[$class] ??= $build();
    }
}
