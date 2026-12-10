<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Attributes;

use App\Deprecated\Support\Files\Enums\RootFolderExemption;
use Attribute;

/**
 * Marks a method that touches files outside the funnel's root folders for a reason the user settled; the architecture test
 * lists its sites apart, by that reason, instead of waiting for them to move.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class OutsideTheRootFolder
{
    public function __construct(public RootFolderExemption $exemption) {}
}
