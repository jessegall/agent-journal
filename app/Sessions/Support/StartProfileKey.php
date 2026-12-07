<?php

declare(strict_types=1);

namespace App\Sessions\Support;

use App\Sessions\Exceptions\ProfileKeyInvalid;
use App\Support\Text\StableKey;
use App\Support\Values\Concerns\SerializesAsText;
use App\Support\Values\Contracts\StringValue;

/**
 * The stable key an agent stores for its start profile.
 */
readonly class StartProfileKey implements StringValue
{
    use SerializesAsText;

    final protected function __construct(
        public string $key,
    ) {}

    final public static function fromString(string $text): static
    {
        if (! StableKey::isValid($text)) {
            throw ProfileKeyInvalid::for($text);
        }

        return new static($text);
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
