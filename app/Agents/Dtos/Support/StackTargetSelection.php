<?php

declare(strict_types=1);

namespace App\Agents\Dtos\Support;

use App\States\Data\StackTarget;

/**
 * The stack a caller asks for, by the target it belongs to.
 */
final readonly class StackTargetSelection
{
    public function __construct(public StackTarget $target) {}
}
