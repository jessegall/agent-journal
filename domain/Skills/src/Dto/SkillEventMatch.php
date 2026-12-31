<?php

declare(strict_types=1);

namespace Domain\Skills\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * A skill that something which happened asks for, with the words of what happened.
 */
final class SkillEventMatch extends JournalDto
{
    /**
     * @param  string  $skillId
     * @param  Option<string>  $shippedKey  none for a skill the journal does not ship
     * @param  string  $moment
     */
    public function __construct(
        public readonly string $skillId,
        public readonly Option $shippedKey,
        public readonly string $moment,
    ) {}
}
