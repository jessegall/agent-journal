<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutineAdmissionClosed;
use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Transaction;
use Spatie\LaravelData\Data;

final readonly class RoutineAdmission
{
    public function __construct(
        private Transaction $transaction,
        private RoutineRegistry $registry,
        private RoutinePayload $payload,
        private RoutineQueue $queue,
    ) {}

    public function submit(RoutineType $type, string $subjectKey, Data $input): RoutineRun
    {
        $this->assertCanSubmit($type, $input);
        $safe = $this->payload->freezeInput($input, $type->version);
        $returning = $this->existing($type, $subjectKey, $safe);

        if ($returning !== null) {
            return $returning;
        }

        $run = RoutineRun::prepare($type, $subjectKey, $safe);
        $this->queue->resume($run->id);

        return $run;
    }

    public function find(RoutineType $type, string $subjectKey): RoutineRun|null
    {
        $subject = new RoutineSubject($type, $subjectKey);
        $reader = RoutineRecord::reader(ReadRoutineSubject::class, $subject);

        return $reader->read()->getOrElse(null);
    }

    private function assertCanSubmit(RoutineType $type, Data $input): void
    {
        if (! $this->queue->isEnabled()) {
            throw RoutineAdmissionClosed::disabled();
        }

        if (! $this->transaction->isOpen()) {
            throw RoutineAdmissionClosed::outsideTransaction();
        }

        $definition = $this->registry->definition($type);

        if ($definition->input !== $input::class) {
            throw RoutinePayloadInvalid::forType($type->key());
        }
    }

    /**
     * @param  array<string|int, mixed>  $input
     */
    private function existing(RoutineType $type, string $subjectKey, array $input): RoutineRun|null
    {
        $run = $this->find($type, $subjectKey);

        if ($this->hasDifferentRunInput($run, $type, $input)) {
            throw RoutinePayloadInvalid::forType($type->key());
        }

        return $run;
    }

    /**
     * @param  array<array-key, mixed>  $input
     * @phpstan-assert-if-true !=null $run
     */
    private function hasDifferentRunInput(
        \App\Bus\Routines\Models\RoutineRun|null $run,
        \App\Bus\Routines\RoutineType $type,
        array $input,
    ): bool
    {
        return $run !== null && ($run->version !== $type->version || RoutinePayload::canonical($run->input) !== $input);
    }
}
