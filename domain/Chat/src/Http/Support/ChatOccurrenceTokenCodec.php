<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use Illuminate\Contracts\Encryption\Encrypter;

/**
 * @deprecated
 */
final readonly class ChatOccurrenceTokenCodec
{
    public function __construct(private Encrypter $encryption, private ScrollTokenReader $tokens) {}

    public function issue(ChatOccurrence $occurrence): string
    {
        return $this->encryption->encrypt($occurrence);
    }

    public function read(string $token): ChatOccurrence|null
    {
        if (! $this->hasToken($token)) {
            return null;
        }

        $occurrence = $this->tokens->read($token);

        if ($this->isChatOccurrence($occurrence)) {
            return $occurrence;
        }

        return null;
    }

    /**
     * @phpstan-assert-if-true ChatOccurrence $occurrence
     */
    private function isChatOccurrence(mixed $occurrence): bool
    {
        return $occurrence instanceof ChatOccurrence;
    }

    /**
     * @phpstan-assert-if-true !'' $token
     */
    private function hasToken(string $token): bool
    {
        return $token !== '';
    }
}
