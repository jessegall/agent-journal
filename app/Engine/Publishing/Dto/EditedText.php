<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * A text as it is now, with the actor who changed it last.
 */
final class EditedText extends JournalDto
{
    /**
     * @param  string  $text
     * @param  Option<string>  $authorId
     */
    public function __construct(
        public readonly string $text,
        public readonly Option $authorId,
    ) {}
}
