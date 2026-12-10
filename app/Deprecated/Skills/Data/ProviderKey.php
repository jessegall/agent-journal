<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Data;

use App\Deprecated\Skills\Exceptions\ProviderKeyInvalid;
use App\Deprecated\Support\Text\StableKey;
use Spatie\LaravelData\Data;

/**
 * The stable name of the provider family a driver runs on, such as anthropic or openai; never an account.
 *
 * @deprecated
 */
final class ProviderKey extends Data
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
