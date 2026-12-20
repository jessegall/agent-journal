<?php

declare(strict_types=1);

namespace Domain\Projects\Attributes;

use Attribute;
use Domain\Projects\Enums\TransferDirection;

/**
 * Says which way the files of a dialog go.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class TransfersFiles
{
    public function __construct(public TransferDirection $direction) {}
}
