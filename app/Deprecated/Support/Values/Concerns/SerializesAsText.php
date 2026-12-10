<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Values\Concerns;

use App\Deprecated\Support\Values\Contracts\StringValue;
use JsonSerializable;

/**
 * A string value sent as its text wherever it is encoded as JSON, such as an Inertia prop read lazily.
 *
 * @phpstan-require-implements StringValue
 * @phpstan-require-implements JsonSerializable
 *
 * @deprecated
 */
trait SerializesAsText
{
    public function jsonSerialize(): string
    {
        return (string) $this;
    }
}
