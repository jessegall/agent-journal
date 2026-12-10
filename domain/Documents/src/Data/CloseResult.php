<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use Spatie\LaravelData\Data;

/**
 * How a close ended: the revision the document is now at, and whether the close published a new one.
 *
 * @deprecated
 */
final class CloseResult extends Data
{
    public function __construct(public readonly int $revisionNumber, public readonly bool $isPublished) {}
}
