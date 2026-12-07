<?php

declare(strict_types=1);

namespace App\Bus\Effects;

use App\Bus\Effects\Exceptions\EffectRefused;
use App\Bus\Effects\Exceptions\RolledBack;
use App\Bus\Enums\EffectOutcome;
use Generator;
use Throwable;

final class EffectSettlement
{
    /** @var list<Throwable> */
    private array $failures = [];

    /** @param list<Generator> $pending */
    public function __construct(
        private readonly EffectOutcome $outcome,
        private array $pending,
    ) {}

    public function drain(): void
    {
        while (($generator = array_pop($this->pending)) !== null) {
            $this->release($generator);
        }
    }

    /** @return list<Throwable> */
    public function failures(): array
    {
        return $this->failures;
    }

    private function release(Generator $generator): void
    {
        $signal = new RolledBack();

        try {
            match ($this->outcome) {
                EffectOutcome::Committed => $generator->next(),
                EffectOutcome::RolledBack => $generator->throw($signal),
                EffectOutcome::Unknown => null,
            };

            if ($generator->valid()) {
                $this->failures[] = EffectRefused::for($generator::class, 'the generator yielded twice');
            }
        } catch (Throwable $failure) {
            if ($this->hasDifferentFailure($failure, $signal)) {
                $this->failures[] = $failure;
            }
        }
    }

    private function hasDifferentFailure(\Throwable $failure, \App\Bus\Effects\Exceptions\RolledBack $signal): bool
    {
        return $failure !== $signal;
    }
}
