<?php

declare(strict_types=1);

namespace Domain\Chat\Data\Attributes\Rules;

use Attribute;
use Domain\Chat\Data\Validation\Rules\FileListRule;
use Spatie\LaravelData\Attributes\Validation\CustomValidationAttribute;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/**
 * Asks that a value be a list of uploaded files, each at most the size limit in kilobytes.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final class FileList extends CustomValidationAttribute
{
    public function __construct(public readonly int $kilobyteLimit) {}

    public function getRules(ValidationPath $path): object
    {
        return new FileListRule($this->kilobyteLimit);
    }
}
