<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Shell\Enums\RedirectType;
use Spatie\LaravelData\Data;
use App\Deprecated\Processes\Data\PlanWord;

/**
 * One descriptor operation of a planned command, in source order: the descriptor, what is done to it and its target
 * (a path, a descriptor number, or a here-document's text).
 *
 * @deprecated
 */
final class PlanRedirect extends Data
{
    public function __construct(
        public readonly int $descriptor,
        public readonly RedirectType $type,
        public readonly PlanWord $target,
    ) {}
}
