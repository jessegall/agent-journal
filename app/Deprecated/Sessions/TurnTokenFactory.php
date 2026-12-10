<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions;

use App\Deprecated\Sessions\Resources\SessionTurnResource;
use Illuminate\Contracts\Encryption\Encrypter;

/**
 * Makes a turn's token from the turn itself, so the same turn recovers it and it is never stored in plain text.
 *
 * @deprecated
 */
final readonly class TurnTokenFactory
{
    public function __construct(private Encrypter $encryption) {}

    public function make(SessionTurnResource $turn): string
    {
        $purpose = "journal-turn-token:{$turn->sessionId}:{$turn->id}";

        return hash_hmac('sha256', $purpose, $this->encryption->getKey());
    }
}
