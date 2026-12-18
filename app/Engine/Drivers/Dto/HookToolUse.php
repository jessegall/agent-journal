<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * What a program's hook says about a tool it used: the id of the call, everything the tool was given and answered as JSON
 * text, and what it printed.
 */
final class HookToolUse extends JournalDto
{
    /**
     * @param  Option<string>  $toolUseId
     * @param  string  $input
     * @param  string  $output
     * @param  Option<string>  $printed  none when the tool printed nothing
     */
    public function __construct(
        public readonly Option $toolUseId,
        public readonly string $input,
        public readonly string $output,
        public readonly Option $printed,
    ) {}
}
