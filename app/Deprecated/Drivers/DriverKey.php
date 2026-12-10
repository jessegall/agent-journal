<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers;

use App\Deprecated\Drivers\Exceptions\DriverKeyInvalid;
use App\Deprecated\Support\Values\Concerns\SerializesAsText;
use App\Deprecated\Support\Values\Contracts\StringValue;

/**
 * The stable name of an agent driver, such as claude-code or codex, as its registration gives it; a third-party driver
 * names its vendor first, such as acme/reader.
 *
 * @deprecated
 */
final readonly class DriverKey implements StringValue
{
    use SerializesAsText;

    public const int CHARACTER_LIMIT = 128;

    private const string PATTERN = '~^[a-z0-9]+(-[a-z0-9]+)*(/[a-z0-9]+(-[a-z0-9]+)*)?$~D';

    private function __construct(
        public string $key,
    ) {}

    public static function fromString(string $text): self
    {
        if (self::hasInvalidDriverKey($text)) {
            throw DriverKeyInvalid::for($text);
        }

        return new self($text);
    }

    /**
     * Whether a package outside the journal registered the driver, its key named under the package's own name, such
     * as acme/reader; such a driver runs only once the owner approved it.
     */
    public function isThirdParty(): bool
    {
        return str_contains($this->key, '/');
    }

    public function isSameAs(self $other): bool
    {
        return $this->key === $other->key;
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

    private static function hasInvalidDriverKey(string $text): bool
    {
        return strlen($text) > self::CHARACTER_LIMIT || preg_match(self::PATTERN, $text) !== 1;
    }
}
