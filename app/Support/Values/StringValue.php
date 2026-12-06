<?php

declare(strict_types=1);

namespace App\Support\Values;

use JsonSerializable;
use Stringable;

/**
 * A value held as one string in storage and on the wire, such as a profile key: made from its text, and read back as
 * it. A model column casts to it with StringValueCast, and a Data property of its type, or any JSON, sends its text.
 */
interface StringValue extends JsonSerializable, Stringable
{
    public static function fromString(string $text): self;

    public function jsonSerialize(): string;
}
