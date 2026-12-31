<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use Attribute;

/**
 * Marks a command that only takes work that waits, such as the hooks of an agent. A recording passes over it: each command
 * it runs for that work is a step of its own, as the work is gone when the recording is played again.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class TakesWaitingWork {}
