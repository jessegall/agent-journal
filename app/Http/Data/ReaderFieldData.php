<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;

/**
 * One labelled value of a record a reader shows, such as a task's status.
 */
final class ReaderFieldData extends Data
{
    public function __construct(
        public readonly string $label,
        public readonly string $value,
    ) {}
}
