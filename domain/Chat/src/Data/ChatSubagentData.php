<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\RecordReaderData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One subagent of a chat, open in the panel beside it: what it is and how far it is, the work it was given, the files it
 * changed and the tools it used, the newest first.
 */
#[TypeScript]
final class ChatSubagentData extends JournalData
{
    /**
     * @param  RecordReaderData  $reader
     * @param  Option<string>  $work
     * @param  list<SubagentFileData>  $files
     * @param  list<ChatActivityData>  $activity
     * @param  string  $agentHref  the address of its own page
     */
    public function __construct(
        public readonly RecordReaderData $reader,
        public readonly Option $work,
        #[DataCollectionOf(SubagentFileData::class)]
        public readonly array $files,
        #[DataCollectionOf(ChatActivityData::class)]
        public readonly array $activity,
        public readonly string $agentHref,
    ) {}
}
