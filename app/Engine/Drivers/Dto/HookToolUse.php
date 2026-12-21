<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a driver's hook says about a tool it used: the id of the call, everything the tool was given and answered as JSON
 * text, what it printed, the pages it found on the web, and the work it handed to a subagent.
 */
final class HookToolUse extends JournalDto
{
    /**
     * @param  Option<string>  $toolUseId
     * @param  string  $input
     * @param  string  $output
     * @param  Option<string>  $printed  none when the tool printed nothing
     * @param  list<WebPage>  $webPages
     * @param  Option<string>  $handedWork  none for a tool that starts no subagent
     */
    public function __construct(
        public readonly Option $toolUseId,
        public readonly string $input,
        public readonly string $output,
        public readonly Option $printed,
        public readonly array $webPages = [],
        public readonly Option $handedWork = new None(),
    ) {}
}
