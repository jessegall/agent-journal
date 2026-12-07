<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Enums\OutcomeTag;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\Exceptions\RoutineTimedOut;
use Generator;

final readonly class RoutineOutcome
{
    private function __construct(
        public OutcomeTag|null $tag,
        public mixed $result,
        public string|null $failureCode = null,
    ) {}

    public static function pending(): self
    {
        return new self(null, null);
    }

    public static function returned(mixed $result): self
    {
        return new self(OutcomeTag::Returned, $result);
    }

    public static function failed(string $code): self
    {
        return new self(OutcomeTag::Thrown, null, $code);
    }

    public function isPending(): bool
    {
        return $this->tag === null;
    }

    /**
     * @param  Generator<int, mixed, mixed, mixed>  $steps
     */
    public function sendTo(Generator $steps, string $entryId): void
    {
        if ($this->tag === OutcomeTag::Thrown) {
            $failure = $this->exception($entryId);
            $steps->throw($failure);

            return;
        }

        $steps->send($this->result);
    }

    private function exception(string $entryId): RoutineActionFailed|RoutineTimedOut
    {
        if ($this->hasTimeoutFailure()) {
            return RoutineTimedOut::forEntry($entryId);
        }

        return RoutineActionFailed::withCode($this->failureCode ?? 'routine_failed');
    }

    private function hasTimeoutFailure(): bool
    {
        return $this->failureCode === 'timeout';
    }
}
