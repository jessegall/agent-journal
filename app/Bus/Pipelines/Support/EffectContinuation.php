<?php

declare(strict_types=1);

namespace App\Bus\Pipelines\Support;

use App\Bus\Effects\CurrentEffectStack;
use App\Bus\Effects\Exceptions\EffectRefused;
use Closure;
use Illuminate\Container\Container;
use Throwable;

final class EffectContinuation
{
    private bool $hasAcquiredEffects = false;

    /** @param Closure(object): object $next */
    public function __construct(private readonly Closure $next) {}

    public function run(object $value): object
    {
        $container = Container::getInstance();
        $effects = $container->make(CurrentEffectStack::class);
        $owner = $effects->owner();

        if ($this->hasAcquiredEffects()) {
            $failure = EffectRefused::for('continuation', 'it already acquired effects');
            $owner?->poison($failure);

            throw $failure;
        }

        $before = $effects->acquisitions();

        try {
            return ($this->next)($value);
        } catch (Throwable $failure) {
            $owner?->poison($failure);

            throw $failure;
        } finally {
            $this->hasAcquiredEffects = $before !== $effects->acquisitions();
        }
    }

    private function hasAcquiredEffects(): bool
    {
        return (bool) ($this->hasAcquiredEffects);
    }
}
