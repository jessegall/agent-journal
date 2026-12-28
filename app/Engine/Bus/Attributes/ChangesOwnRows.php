<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use Attribute;

/**
 * Marks a command that changes only rows of its own, such as those of one agent. It is done again only when another
 * changed the same row meanwhile, and not when another read beside it.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class ChangesOwnRows {}
