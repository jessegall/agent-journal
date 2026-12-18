<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\EntryDefinitionData;

/**
 * The next revision of a local toolkit as it is reviewed: the version it was made from, its name, the definition its
 * contents make, and the fingerprint of the review its author saw.
 */
final class EntryChange extends JournalDto
{
    /**
     * @param  int  $version
     * @param  string  $name
     * @param  EntryDefinitionData  $definition
     * @param  Option<string>  $preview  none when the author saw no review, as an agent through a tool
     */
    public function __construct(
        public readonly int $version,
        public readonly string $name,
        public readonly EntryDefinitionData $definition,
        public readonly Option $preview,
    ) {}
}
