<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Values\Contracts;

use JsonSerializable;
use Stringable;

/**
 * A value held as one string in storage and on the wire, such as a profile key: made from its text, and read back as
 * it. A model column casts to it with StringValueCast, and a Data property of its type, or any JSON, sends its text.
 *
 * @deprecated
 */
interface StringValue extends JsonSerializable, Stringable
{
    /**
     * The value its text holds; a text that is no such value is refused.
     */
    public static function fromString(string $text): self;

    /**
     * Its text, as JSON sends it.
     */
    public function jsonSerialize(): string;
}
