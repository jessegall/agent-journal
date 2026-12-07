<?php

declare(strict_types=1);

namespace App\Bus\Effects;

use App\Bus\Effects\Exceptions\EffectRefused;
use Closure;
use Generator;
use Illuminate\Container\Attributes\Scoped;
use Throwable;

#[Scoped]
final class CurrentEffectStack
{
    private EffectStack|null $owner = null;

    /** @var (Closure(string): void) | null */
    private Closure|null $admit = null;

    private bool $isSettling = false;

    private int $acquisitions = 0;

    /**
     * @template TResult
     *
     * @param  Closure(string): void  $admit
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function within(EffectStack $owner, Closure $admit, Closure $work): mixed
    {
        $this->assertOutsideSettlement();
        $previousOwner = $this->owner;
        $previousAdmission = $this->admit;
        $this->owner = $owner;
        $this->admit = $admit;

        try {
            return $work();
        } finally {
            $this->owner = $previousOwner;
            $this->admit = $previousAdmission;
        }
    }

    /** @param Closure(): Generator $open */
    public function acquire(string $step, Closure $open): mixed
    {
        $this->assertOutsideSettlement();

        if ($this->hasNoEffectOwner()) {
            throw EffectRefused::for($step, 'there is no effect owner');
        }

        try {
            ($this->admit)($step);
            $this->acquisitions++;

            return $this->owner->acquire($step, $open);
        } catch (Throwable $failure) {
            $this->owner->poison($failure);

            throw $failure;
        }
    }

    public function acquisitions(): int
    {
        return $this->acquisitions;
    }

    public function owner(): EffectStack|null
    {
        return $this->owner;
    }

    /** @param Closure(): void $work */
    public function settle(Closure $work): void
    {
        $this->assertOutsideSettlement();
        $this->isSettling = true;

        try {
            $work();
        } finally {
            $this->isSettling = false;
        }
    }

    public function assertOutsideSettlement(): void
    {
        if ($this->isSettling()) {
            throw EffectRefused::for('settlement', 'only effect release is allowed');
        }
    }

    /**
     * @phpstan-assert-if-false !=null $this->owner
     * @phpstan-assert-if-false !=null $this->admit
     */
    private function hasNoEffectOwner(): bool
    {
        return $this->owner === null || $this->admit === null;
    }

    private function isSettling(): bool
    {
        return (bool) ($this->isSettling);
    }
}
