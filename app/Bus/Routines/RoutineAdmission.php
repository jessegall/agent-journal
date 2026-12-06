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

        $safe = $this->payload->freezeInput($input, $type->version);
        $run = RoutineRun::prepare($type, $subjectKey, $safe);
        $this->queue->resume($run->id);

        return $run;
    }
}
