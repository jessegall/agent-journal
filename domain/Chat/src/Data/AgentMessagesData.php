<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\RecordReaderData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What agents write to each other, to read beside a chat.
 */
#[TypeScript]
final class AgentMessagesData extends JournalData
{
    /**
     * @param  RecordReaderData  $reader  the agents that write, and what one of them does now
     * @param  ChatEntryListData  $entries  the newest messages, the first written first
     * @param  string  $readOnlyLine  why there is no field to write in
     */
    public function __construct(
        public readonly RecordReaderData $reader,
        public readonly ChatEntryListData $entries,
        public readonly string $readOnlyLine,
    ) {}
}
