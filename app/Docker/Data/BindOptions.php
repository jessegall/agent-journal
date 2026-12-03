<?php

declare(strict_types=1);

namespace App\Docker\Data;

use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;

/**
 * The options of a bind mount: a non-recursive bind shows the container only the folder it was given.
 */
final class BindOptions extends Data
{
    public function __construct(
        #[MapOutputName('NonRecursive')]
        public readonly bool $isNonRecursive,
    ) {}
}
