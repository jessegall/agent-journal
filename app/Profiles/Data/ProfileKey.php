<?php

declare(strict_types=1);

namespace App\Profiles\Data;

use App\Profiles\Exceptions\ProfileKeyInvalid;
use App\Support\Text\StableKey;
use Spatie\LaravelData\Data;

/**
 * The stable name of a profile, such as journal-reviewer: lowercase ASCII words joined by single hyphens, 1 to 64
 * characters, independent of the profile's label and record id.
 */
final class ProfileKey extends Data
{
    private function __construct(
        public readonly string $key,
    ) {}

    public static function fromString(string $text): self
    {
        if (! StableKey::isValid($text)) {
            throw ProfileKeyInvalid::for($text);
        }

        return new self($text);
    }

    public function __toString(): string
    {
        return $this->key;
    }
}
