<?php

declare(strict_types=1);

namespace App\Bus\Attributes;

use App\Bus\Enums\CommandEntry;
use Attribute;

/**
 * The trusted entry a Core command belongs to; a command without it is an application command.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class CommandEntryAttribute
{
    public function __construct(public CommandEntry $entry) {}
}
