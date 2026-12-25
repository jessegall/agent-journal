<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * What a driver's hook says about a tool it used: the id of the call, everything the tool was given and answered as JSON
 * text, what it printed, the pages it found on the web, the work it handed to a subagent, what the agent says a command is
 * for, and whether it is about one file or failed.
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
     * @param  Option<string>  $purpose  what the agent wrote with a command that it does; none when it wrote nothing
     * @param  bool  $isAboutFile  whether the tool reads or changes one file
     * @param  bool  $hasFailed
     */
    public function __construct(
        public readonly Option $toolUseId,
        public readonly string $input,
        public readonly string $output,
        public readonly Option $printed,
        public readonly array $webPages = [],
        public readonly Option $handedWork = new None(),
        public readonly Option $purpose = new None(),
        public readonly bool $isAboutFile = false,
        public readonly bool $hasFailed = false,
    ) {}

    /**
     * The end of a tool that failed for this reason, of which the driver itself said nothing.
     */
    public static function failedFor(string $reason): self
    {
        return new self(
            new None(),
            input: 'null',
            output: json_encode($reason, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            printed: new Some($reason),
            hasFailed: true,
        );
    }
}
