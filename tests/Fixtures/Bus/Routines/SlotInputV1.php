<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\PayloadCodec;

final readonly class SlotInputV1 extends PayloadCodec
{
    public function encode(object $input): array
    {
        if ($input instanceof SlotInput || $input instanceof SlotAvailable || $input instanceof ReadSlowSlot) {
            return ['slot' => $input->slot];
        }

        throw RoutinePayloadInvalid::forType(SlotInput::class);
    }

    public function decode(string $type, array $payload): SlotInput|SlotAvailable|ReadSlowSlot
    {
        if ($payload !== ['slot' => 'A']) {
            throw RoutinePayloadInvalid::forType($type);
        }

        return match ($type) {
            SlotInput::class => SlotInput::from($payload),
            SlotAvailable::class => new SlotAvailable('A'),
            ReadSlowSlot::class => new ReadSlowSlot('A'),
            default => throw RoutinePayloadInvalid::forType($type),
        };
    }
}
