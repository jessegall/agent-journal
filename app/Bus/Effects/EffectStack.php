<?php

declare(strict_types=1);

namespace App\Bus\Effects;

use App\Bus\Effects\Exceptions\EffectRefused;
use App\Bus\Enums\EffectOutcome;
use Closure;
use Generator;
use Throwable;
use WeakMap;

final class EffectStack
{
    /** @var list<Generator> */
    private array $pending = [];

    /** @var WeakMap<Generator, true> */
    private WeakMap $seen;

    private bool $isSealed = false;

    private Throwable|null $failure = null;

    public function __construct()
    {
        $this->seen = new WeakMap();
    }

    /** @param Closure(): Generator $open */
    public function acquire(string $step, Closure $open): mixed
    {
        $this->assertHealthy();

        if ($this->isSealed()) {
            throw EffectRefused::for($step, 'the owner has closed acquisition');
        }

        try {
            $generator = $open();

            if ($this->hasSeenGenerator($generator)) {
                throw EffectRefused::for($step, 'the generator was already used');
            }

            $this->seen[$generator] = true;

            if (! $generator->valid()) {
                throw EffectRefused::for($step, 'the generator finished without yielding');
            }

            $this->pending[] = $generator;

            return $generator->current();
        } catch (Throwable $failure) {
            $this->poison($failure);

            throw $failure;
        }
    }

    public function poison(Throwable $failure): void
    {
        $this->failure ??= $failure;
    }

    public function assertHealthy(): void
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }
    }

    public function seal(): void
    {
        $this->isSealed = true;
    }

    public function claimSettlement(EffectOutcome $outcome): EffectSettlement
    {
        $this->seal();
        $settlement = new EffectSettlement($outcome, $this->pending);
        $this->abandonToInventory();

        return $settlement;
    }

    public function abandonToInventory(): void
    {
        $this->seal();
        $this->pending = [];
        $this->seen = new WeakMap();
        $this->failure = null;
    }

    private function isSealed(): bool
    {
        return (bool) ($this->isSealed);
    }

    private function hasSeenGenerator(\Generator $generator): bool
    {
        return isset($this->seen[$generator]);
    }
}
