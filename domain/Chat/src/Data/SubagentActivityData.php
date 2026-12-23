<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Carbon\CarbonImmutable;
use Domain\Chat\Data\Builders\SubagentActivityDataBuilder;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One step of a subagent, in words: a command with what it printed, or one or more files it read or changed in a row.
 */
#[TypeScript]
#[Buildable]
final class SubagentActivityData extends JournalData
{
    use SubagentActivityDataBuilder;

    /**
     * @param  string  $key
     * @param  Icon  $icon
     * @param  string  $words
     * @param  bool  $isRawCommand  whether the words are the command itself, as the agent wrote none for it
     * @param  list<string>  $names  the files of a line that stands for several
     * @param  Option<ChatTerminalLineData>  $command
     * @param  bool  $opensToCall  whether it opens to what the tool was given and answered
     * @param  Option<string>  $failure  the word for how it went wrong; none for what went well or still runs
     * @param  CarbonImmutable  $startedAt
     * @param  Option<string>  $finishedAt
     */
    public function __construct(
        public readonly string $key,
        public readonly Icon $icon,
        public readonly string $words,
        public readonly bool $isRawCommand,
        public readonly array $names,
        public readonly Option $command,
        public readonly bool $opensToCall,
        public readonly Option $failure,
        public readonly CarbonImmutable $startedAt,
        public readonly Option $finishedAt,
    ) {}
}
