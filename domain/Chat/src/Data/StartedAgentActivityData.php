<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One step of a child agent, in words that fill one line: a tool it used, or the files it read or changed in a row.
 */
#[TypeScript]
final class StartedAgentActivityData extends JournalData
{
    /**
     * @param  string  $key
     * @param  Icon  $icon
     * @param  string  $words
     * @param  bool  $isRawCommand  whether the words are the command itself, as the agent wrote none for it
     * @param  list<string>  $names  the files of a line that stands for several
     * @param  bool  $canOpenCall  whether the full tool call can be opened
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
        #[MapOutputName('opensToCall')]
        public readonly bool $canOpenCall,
        public readonly Option $failure,
        public readonly CarbonImmutable $startedAt,
        public readonly Option $finishedAt,
    ) {}
}
