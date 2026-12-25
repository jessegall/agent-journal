<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the box of messages between agents shows beside its newest message, whose writer and text the entry holds.
 */
#[TypeScript]
final class AgentMessageData extends JournalData
{
    /**
     * @param  string  $inboxId  the inbox the agents write in
     * @param  list<ChatAuthorData>  $recipients  who the newest message is for
     * @param  Option<ChatReplyData>  $previous  the message before the newest
     * @param  int  $count  how many messages the box holds
     * @param  list<string>  $fileNames  the files of the newest message
     * @param  bool  $isLast  whether no later box of the same agents stands in the chat
     */
    public function __construct(
        #[Ulid]
        public readonly string $inboxId,
        #[DataCollectionOf(ChatAuthorData::class)]
        public readonly array $recipients,
        public readonly Option $previous,
        public readonly int $count,
        public readonly array $fileNames,
        public readonly bool $isLast,
    ) {}
}
