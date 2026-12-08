<?php

declare(strict_types=1);

namespace App\Bus\Attributes;

use App\Bus\Enums\CommandEntry;
use Attribute;

/**
 * The entry a command belongs to, and the reason the journal runs it for when it runs it itself; a command without it
 * is an application command a user or an agent asks for.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class CommandEntryAttribute
{
    public function __construct(public CommandEntry $entry, public string $reason = '') {}

    /**
     * Whether the journal may run the command itself: it names the reason it does.
     */
    public function hasReason(): bool
    {
        return trim($this->reason) !== '';
    }
}
