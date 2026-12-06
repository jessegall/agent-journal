<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\PayloadCodec;

final readonly class SlotNoticeV1 extends PayloadCodec
{
    public function encode(object $input): array
    {
        if (! $input instanceof SlotNotice) {
            throw RoutinePayloadInvalid::forType(SlotNotice::class);
        }

        return ['slot' => $input->slot, 'relevant' => $input->isRelevant];
    }

    public function decode(string $type, array $payload): SlotNotice
    {
        $relevant = $payload['relevant'] ?? null;

        if ($type !== SlotNotice::class || ! is_bool($relevant) || ($payload['slot'] ?? null) !== 'A') {
            throw RoutinePayloadInvalid::forType($type);
        }

        return SlotNotice::from(['slot' => 'A', 'isRelevant' => $relevant]);
    }
}
