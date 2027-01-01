<?php

declare(strict_types=1);

namespace Domain\Skills\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Publishing\Dto\EditedText;

/**
 * The SKILL.md of a skill the journal offers, before it is told which agents get it.
 */
final class OfferedSkillFile extends JournalDto
{
    /**
     * @param  string  $folder
     * @param  Option<string>  $shippedKey  none for a skill the journal does not ship
     * @param  string  $path
     * @param  EditedText  $text
     */
    public function __construct(
        public readonly string $folder,
        public readonly Option $shippedKey,
        public readonly string $path,
        public readonly EditedText $text,
    ) {}
}
