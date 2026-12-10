<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use App\Deprecated\Bus\RequestKey;
use App\Deprecated\Support\Exceptions\CallKeyInvalid;
use Illuminate\Support\Str;

/**
 * The request key a keyed write is sent under, so a repeat answers the first result: 1 to 64 letters, digits or
 * hyphens, a ULID when made fresh. It is not the bus's request-scoped RequestKey holder.
 *
 * @deprecated
 */
final readonly class CallKey
{
    private const string PATTERN = '/^[A-Za-z0-9-]{1,64}$/D';

    public string $value;

    /**
     * @throws CallKeyInvalid
     */
    public function __construct(string|null $suppliedKey = null)
    {
        $key = $suppliedKey ?? Str::ulid()->toString();

        if ($this->hasInvalidKey($key)) {
            throw CallKeyInvalid::for($key);
        }

        $this->value = $key;
    }

    /**
     * The key a console option names, or a fresh one when the option is absent; a malformed one is refused before any
     * call.
     *
     * @throws CallKeyInvalid
     */
    public static function fromOption(string|null $option = null): self
    {
        return new self($option);
    }

    private function hasInvalidKey(string $key): bool
    {
        return preg_match(self::PATTERN, $key) !== 1;
    }
}
