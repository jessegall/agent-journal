<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\IntegrationListType;

/**
 * One list a service declares: its key, what it holds and why, where it is read, and which fields name an item.
 */
final class IntegrationToolData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly IntegrationListType $type,
        public readonly string $purpose,
        public readonly string $source,
        public readonly string $title,
        public readonly string $detail,
    ) {}

    /**
     * The name of the list in a card or a reader: what it holds.
     */
    public function label(): string
    {
        return $this->type->label();
    }
}
