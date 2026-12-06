<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\PayloadCodec;

final readonly class SlotPlanV1 extends PayloadCodec
{
    public function __construct(private readonly SlotFixture $fixture) {}

    public function encode(object $input): array
    {
        if (! $input instanceof SlotPlan) {
            throw RoutinePayloadInvalid::forType(SlotPlan::class);
        }

        $this->fixture->reachWait();

        return ['slot' => $input->slot, 'iterations' => $input->iterations, 'deadline' => $input->deadline];
    }

    public function decode(string $type, array $payload): SlotPlan
    {
        $iterations = $payload['iterations'] ?? null;

        if ($type !== SlotPlan::class || ($payload['slot'] ?? null) !== 'A' || ! is_int($iterations) || $iterations < 1) {
            throw RoutinePayloadInvalid::forType($type);
        }

        $deadline = $payload['deadline'] ?? null;

        if ($deadline !== null && ! is_string($deadline)) {
            throw RoutinePayloadInvalid::forType($type);
        }

        return SlotPlan::from(['slot' => 'A', 'iterations' => $iterations, 'deadline' => $deadline]);
    }
}
