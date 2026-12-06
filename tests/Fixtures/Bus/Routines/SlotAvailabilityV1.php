<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\PayloadCodec;

final readonly class SlotAvailabilityV1 implements PayloadCodec
{
    public function __construct(private SlotFixture $fixture) {}

    public function encode(object $input): array
    {
        $this->fixture->reachDescription();

        if (! $input instanceof DescribeSlot) {
            throw RoutinePayloadInvalid::forType(DescribeSlot::class);
        }

        return ['slot' => $input->slot, 'available' => $input->isAvailable];
    }

    public function decode(string $type, array $payload): DescribeSlot
    {
        $slot = $payload['slot'] ?? null;
        $available = $payload['available'] ?? null;

        if ($type !== DescribeSlot::class || $slot !== 'A' || ! is_bool($available) || count($payload) !== 2) {
            throw RoutinePayloadInvalid::forType($type);
        }

        return new DescribeSlot($slot, $available);
    }
}
