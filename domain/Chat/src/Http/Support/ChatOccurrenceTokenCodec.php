<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use Illuminate\Contracts\Encryption\Encrypter;

final readonly class ChatOccurrenceTokenCodec
{
    public function __construct(private Encrypter $encryption, private ScrollTokenReader $tokens) {}

    public function issue(ChatOccurrence $occurrence): string
    {
        return $this->encryption->encrypt($occurrence);
    }

    public function read(string $token): ChatOccurrence|null
    {
        if ($token === '') {
            return null;
        }

        $occurrence = $this->tokens->read($token);

        if ($occurrence instanceof ChatOccurrence) {
            return $occurrence;
        }

        return null;
    }
}
