<?php

declare(strict_types=1);

namespace Domain\Scripts\Dto;

use App\Engine\Data\JournalDto;

/**
 * Whether the record a new script belongs to is of a kind an enabled domain registers; always for a script of everybody.
 */
final class ScriptBindingPresence extends JournalDto
{
    public function __construct(
        public readonly bool $isRegistered,
    ) {}
}
