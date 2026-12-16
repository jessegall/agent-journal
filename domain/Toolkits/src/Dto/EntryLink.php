<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Enums\EntryType;

/**
 * A pin one entry names, with the type the entry it names must have.
 */
final class EntryLink extends JournalDto
{
    public function __construct(
        public readonly EntryReferenceData $reference,
        public readonly EntryType $type,
    ) {}

    /**
     * A link to a kit.
     */
    public static function toolkit(EntryReferenceData $reference): self
    {
        return new self($reference, EntryType::Toolkit);
    }

    /**
     * A link to a tool.
     */
    public static function tool(EntryReferenceData $reference): self
    {
        return new self($reference, EntryType::Tool);
    }

    /**
     * A link to an install step.
     */
    public static function step(EntryReferenceData $reference): self
    {
        return new self($reference, EntryType::Step);
    }
}
