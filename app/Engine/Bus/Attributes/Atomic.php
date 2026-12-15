<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use Attribute;

/**
 * Marks a command whose handler may dispatch other commands: each runs at once in the same transaction and gives back
 * its result, and the events and jobs of all of them are sent once, after the whole commit.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Atomic {}
