<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;

/**
 * The options of a bind mount: a non-recursive bind shows the container only the folder it was given.
 *
 * @deprecated
 */
final class BindOption extends Data
{
    public function __construct(
        #[MapOutputName('NonRecursive')]
        public readonly bool $isNonRecursive,
    ) {}
}
