<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Sessions\Models\SessionTurn;
use Illuminate\Contracts\Encryption\Encrypter;

/**
 * Makes a turn's token from the turn itself, so the same turn recovers it and it is never stored in plain text.
 */
final readonly class TurnTokenFactory
{
    public function __construct(private Encrypter $encryption) {}

    public function make(SessionTurn $turn): string
    {
        $purpose = "journal-turn-token:{$turn->session_id}:{$turn->id}";

        return hash_hmac('sha256', $purpose, $this->encryption->getKey());
    }
}
