<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Extensions\Data\ExtensionFacts;

/**
 * What reading the files of an extension gave: its facts, what it names of others, and what its composer.json asks.
 */
final class ExtensionReading extends JournalDto
{
    /**
     * @param  ExtensionFacts  $facts
     * @param  list<string>  $usedClasses  every class of App\, Domain\ or Extension\ the code names
     * @param  list<string>  $requirements  the names composer.json requires
     * @param  list<ExtensionRefusal>  $refusals  what is wrong with how its domains are laid out
     */
    public function __construct(
        public readonly ExtensionFacts $facts,
        public readonly array $usedClasses,
        public readonly array $requirements,
        public readonly array $refusals,
    ) {}
}
