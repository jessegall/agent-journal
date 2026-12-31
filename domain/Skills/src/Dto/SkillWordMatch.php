<?php

declare(strict_types=1);

namespace Domain\Skills\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * A skill that a shown message asks for, with the word of the skill that did, if it was a word.
 */
final class SkillWordMatch extends JournalDto
{
    /**
     * @param  string  $skillId
     * @param  string  $name
     * @param  Option<string>  $shippedKey  none for a skill the journal does not ship
     * @param  Option<string>  $word  none for a message that asks for it whatever its words
     */
    public function __construct(
        public readonly string $skillId,
        public readonly string $name,
        public readonly Option $shippedKey,
        public readonly Option $word,
    ) {}
}
