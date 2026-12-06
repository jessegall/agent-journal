<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\PayloadCodec;

final class SlotInputV1 implements PayloadCodec
{
    public function encode(object $input): array
    {
        if ($input instanceof SlotInput || $input instanceof SlotAvailable) {
            return ['slot' => $input->slot];
        }

        throw RoutinePayloadInvalid::forType(SlotInput::class);
    }

    public function decode(string $type, array $payload): SlotInput|SlotAvailable
    {
        if ($payload !== ['slot' => 'A']) {
            throw RoutinePayloadInvalid::forType($type);
        }

        return match ($type) {
            SlotInput::class => SlotInput::from($payload),
            SlotAvailable::class => new SlotAvailable('A'),
            default => throw RoutinePayloadInvalid::forType($type),
        };
    }
}
