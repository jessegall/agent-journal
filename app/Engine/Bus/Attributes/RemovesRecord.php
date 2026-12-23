<?php

declare(strict_types=1);

namespace App\Engine\Bus\Attributes;

use Attribute;

/**
 * Marks a command that takes the record it targets out of every list and page while its row stays, as archiving does. A
 * command that deletes its record needs no mark.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class RemovesRecord {}
