<?php

declare(strict_types=1);

namespace App\Data\Attributes\Rules;

use App\Data\Validation\Rules\MaxBytesRule;
use Attribute;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Asks that a text hold at most this many bytes.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class MaxByteCount extends CustomValidationAttribute
{
    public function __construct(public readonly int $byteLimit) {}

    public function getRules(ValidationPath $path): object
    {
        return new MaxBytesRule($this->byteLimit);
    }
}
