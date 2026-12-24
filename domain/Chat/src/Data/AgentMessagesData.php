<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\RecordReaderData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What agents write to each other, to read beside a chat.
 */
#[TypeScript]
final class AgentMessagesData extends JournalData
{
    /**
     * @param  RecordReaderData  $reader  the agents that write, and what one of them does now
     * @param  list<TalkMessageData>  $messages  the newest messages, the first written first
     */
    public function __construct(
        public readonly RecordReaderData $reader,
        #[DataCollectionOf(TalkMessageData::class)]
        public readonly array $messages,
    ) {}
}
