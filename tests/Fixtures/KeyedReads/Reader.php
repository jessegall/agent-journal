<?php

declare(strict_types=1);

namespace Tests\Fixtures\KeyedReads;

final class Reader
{
    public function sender(Envelope $envelope): string
    {
        return $envelope->values['sender'] ?? '';
    }

    public function subject(Envelope $envelope): string
    {
        return $envelope->payload['subject'];
    }

    public function held(Envelope $envelope): string
    {
        $values = $envelope->values;

        return $values['sender'];
    }

    public function byKey(Envelope $envelope, string $key): string
    {
        $given = ['sender' => 'Ada'];

        return $envelope->values[$key] ?? $given['sender'];
    }
}
