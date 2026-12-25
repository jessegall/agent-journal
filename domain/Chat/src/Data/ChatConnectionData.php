<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Chat\Enums\ChatConnectionState;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The other place a chat is shared with, how the line to it is, and which messages are not there yet.
 */
#[TypeScript]
final class ChatConnectionData extends JournalData
{
    /**
     * @param  string  $name
     * @param  ChatConnectionState  $state
     * @param  Option<string>  $since  when it was heard last, in ISO 8601; none while it is there
     * @param  list<string>  $waitingIds  the messages written here that the other place did not get yet
     * @param  Option<ChatHeldMessageData>  $held  the message that waits for the user; none when the agents answer all
     * @param  list<ChatWorkOptionData>  $workOptions  what the agents here may do in the chat; empty for who cannot choose
     * @param  list<PageActionData>  $workSettings  what opens the settings of what the agents use there
     * @param  Option<ChatEndingData>  $ending  how the chat ended; none while it is shared
     */
    public function __construct(
        public readonly string $name,
        public readonly ChatConnectionState $state,
        public readonly Option $since,
        public readonly array $waitingIds,
        public readonly Option $held,
        public readonly array $workOptions,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $workSettings,
        public readonly Option $ending,
    ) {}
}
