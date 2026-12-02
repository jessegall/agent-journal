<?php

declare(strict_types=1);

namespace App\Agents\Data;

use App\Agents\Exceptions\ProviderKeyInvalid;
use App\Support\Text\StableKey;
use Spatie\LaravelData\Dto;

/**
 * The stable name of the provider family a driver runs on, such as anthropic or openai; never an account.
 */
final class ProviderKey extends Dto
{
    private function __construct(
        public readonly string $key,
    ) {}

    public static function fromString(string $text): self
    {
        if (! StableKey::isValid($text)) {
            throw ProviderKeyInvalid::for($text);
        }

        return new self($text);
    }

    public function __toString(): string
    {
        return $this->key;
    }
}
