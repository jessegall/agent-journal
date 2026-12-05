<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;

final readonly class ChatOccurrenceTokens
{
    public function __construct(private Encrypter $encryption) {}

    public function issue(ChatOccurrence $occurrence): string
    {
        return $this->encryption->encrypt($occurrence);
    }

    public function read(string $token): ChatOccurrence|null
    {
        if ($token === '') {
            return null;
        }

        try {
            $occurrence = $this->encryption->decrypt($token);

            return $occurrence instanceof ChatOccurrence ? $occurrence : null;
        } catch (DecryptException) {
            return null;
        }
    }
}
