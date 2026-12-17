<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Enums\IntegrationListType;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * One list a service declares: its key, what it holds and why, where it is read, and which fields name an item.
 */
final class IntegrationToolData extends JournalData
{
    public function __construct(
        #[Regex('/\A[a-z][a-z0-9_]{0,31}\z/')]
        public readonly string $key,
        public readonly IntegrationListType $type,
        #[Filled, Max(100)]
        public readonly string $purpose,
        #[Filled, Max(200)]
        public readonly string $source,
        #[Regex('/\A[A-Za-z][A-Za-z0-9_]{0,63}\z/')]
        public readonly string $title,
        #[Regex('/\A[A-Za-z][A-Za-z0-9_]{0,63}\z/')]
        public readonly string $detail,
    ) {}

    /**
     * The name of the list in a card or a reader: what it holds, then its key.
     */
    public function label(): string
    {
        $noun = $this->type->label();

        return "{$noun} ({$this->key})";
    }
}
