<?php

declare(strict_types=1);

namespace App\Engine\States\Attributes;

use Attribute;

/**
 * A number of a state that goes up as an agent works and that no rule for a tool reads, so it is saved by itself, without
 * the lock on the stack.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Counted {}
