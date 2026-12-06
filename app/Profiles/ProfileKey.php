<?php

declare(strict_types=1);

namespace App\Profiles;

use App\Profiles\Exceptions\ProfileKeyInvalid;
use App\Support\Text\StableKey;
use App\Support\Values\Concerns\SerializesAsText;
use App\Support\Values\Contracts\StringValue;

/**
 * The stable name of a profile, such as journal-reviewer: lowercase ASCII words joined by single hyphens, 1 to 64
 * characters, independent of the profile's label and record id.
 */
final readonly class ProfileKey implements StringValue
{
    use SerializesAsText;

    private function __construct(
        public string $key,
    ) {}

    public static function fromString(string $text): self
    {
        if (! StableKey::isValid($text)) {
            throw ProfileKeyInvalid::for($text);
        }

        return new self($text);
    }

    /**
     * Whether the other key holds the same text.
     */
    public function equals(self $other): bool
    {
        return $this->key === $other->key;
    }

    public function __toString(): string
    {
        return $this->key;
    }
}
