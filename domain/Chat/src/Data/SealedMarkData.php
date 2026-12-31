<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalData;
use Domain\Chat\Dto\MarkBinding;

/**
 * What the sealed text of a chat mark holds: the binding it was sealed for, and its private content.
 */
final class SealedMarkData extends JournalData
{
    /**
     * @param  list<string>  $binding
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly array $binding,
        #[KeyedByName('the name of each fact the mark seals')]
        public readonly array $payload,
    ) {}

    /**
     * Whether the content was sealed for the binding.
     */
    public function isFor(MarkBinding $binding): bool
    {
        return $this->binding === $binding->toList();
    }
}
