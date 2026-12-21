<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The task the agent of a chat works on now, with what it last wrote on it, and those of the others that work for the
 * chat.
 */
#[TypeScript]
final class CurrentTaskData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $agentName  the agent of the chat, who has the task
     * @param  int  $number
     * @param  string  $title
     * @param  string  $href
     * @param  Option<string>  $startedAt  none for one started before the journal kept it
     * @param  Option<string>  $logText  the last line its agent wrote on it
     * @param  Option<string>  $logAt
     * @param  list<CurrentTaskLineData>  $others
     */
    public function __construct(
        public readonly string $key,
        public readonly string $agentName,
        public readonly int $number,
        public readonly string $title,
        public readonly string $href,
        public readonly Option $startedAt,
        public readonly Option $logText,
        public readonly Option $logAt,
        #[DataCollectionOf(CurrentTaskLineData::class)]
        public readonly array $others,
    ) {}
}
