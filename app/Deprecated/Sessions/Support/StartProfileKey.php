<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Support;

use App\Deprecated\Sessions\Exceptions\ProfileKeyInvalid;
use App\Deprecated\Support\Text\StableKey;
use App\Deprecated\Support\Values\Concerns\SerializesAsText;
use App\Deprecated\Support\Values\Contracts\StringValue;

/**
 * The stable key an agent stores for its start profile.
 *
 * @deprecated
 */
final readonly class StartProfileKey implements StringValue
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
