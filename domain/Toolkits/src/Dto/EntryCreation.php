<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\EntryDefinitionData;

/**
 * A new local toolkit as it is reviewed: the free key made of its name, its name, the definition its contents make, and
 * the fingerprint of the review its author saw.
 */
final class EntryCreation extends JournalDto
{
    /**
     * @param  string  $key
     * @param  string  $name
     * @param  EntryDefinitionData  $definition
     * @param  Option<string>  $preview  none when the author saw no review, as an agent through a tool
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly EntryDefinitionData $definition,
        public readonly Option $preview,
    ) {}
}
