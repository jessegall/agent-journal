<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Data;

use Spatie\LaravelData\Data;

/**
 * Which ways of working in a folder its probes proved, each on its own; a way not yet probed is not proved.
 *
 * @deprecated
 */
final class ProjectFolderCapabilitiesData extends Data
{
    public function __construct(
        public readonly bool $allowsDirectRead,
        public readonly bool $allowsDirectWrite,
        public readonly bool $allowsLinkedRead,
        public readonly bool $allowsLinkedWrite,
    ) {}
}
