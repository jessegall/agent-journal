<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Data\PanelItemData;
use App\Http\Data\RecordReaderData;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One subagent of a chat, open in the panel beside it: what it is and does now, its report, the records it works on with
 * what it wrote about them, what it and its agent wrote each other, what it did and the files it changed.
 */
#[TypeScript]
final class ChatSubagentData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $name
     * @param  Option<string>  $parentName  none once the agent that started it was deleted
     * @param  RecordReaderData  $reader
     * @param  Option<PageActionData>  $stop  none for a subagent that is still, or only its driver can stop
     * @param  Option<SubagentNowData>  $now  none for one that is finished, or that did nothing yet
     * @param  Option<string>  $reportHtml
     * @param  CarbonImmutable  $changedAt
     * @param  Option<string>  $work
     * @param  list<PanelItemData>  $records  those it works on now first
     * @param  list<SubagentLogLineData>  $log  the newest first
     * @param  list<SubagentLineData>  $messages  the first written first
     * @param  list<SubagentActivityData>  $activity  the newest first
     * @param  list<ChatEditedFileData>  $files
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly Option $parentName,
        public readonly RecordReaderData $reader,
        public readonly Option $stop,
        public readonly Option $now,
        public readonly Option $reportHtml,
        public readonly CarbonImmutable $changedAt,
        public readonly Option $work,
        #[DataCollectionOf(PanelItemData::class)]
        public readonly array $records,
        #[DataCollectionOf(SubagentLogLineData::class)]
        public readonly array $log,
        #[DataCollectionOf(SubagentLineData::class)]
        public readonly array $messages,
        #[DataCollectionOf(SubagentActivityData::class)]
        public readonly array $activity,
        #[DataCollectionOf(ChatEditedFileData::class)]
        public readonly array $files,
    ) {}
}
