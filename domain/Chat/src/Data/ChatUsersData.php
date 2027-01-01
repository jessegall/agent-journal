<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\ReaderSettingData;
use App\Http\Data\ShareSectionData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The other users of the journal, each with what they may do in a chat, and what its agents work with there.
 */
#[TypeScript]
final class ChatUsersData extends JournalData
{
    /**
     * The title of the dialog.
     */
    #[Computed]
    public string $title {
        get => __('chat.users.title');
    }

    /**
     * The label of the button that closes the dialog.
     */
    #[Computed]
    public string $closeLabel {
        get => __('core.frontend.words.close');
    }

    /**
     * @param  string  $line  what an invitation does, or why there is nothing to choose
     * @param  list<ReaderSettingData>  $users  each user with the choice of what they may do
     * @param  list<AgentAccessLineData>  $accesses  what the agents of the chat work with there
     * @param  Option<ShareSectionData>  $section  the second way to share the chat
     */
    public function __construct(
        public readonly string $line,
        #[DataCollectionOf(ReaderSettingData::class)]
        public readonly array $users,
        #[DataCollectionOf(AgentAccessLineData::class)]
        public readonly array $accesses,
        public readonly Option $section = new None(),
    ) {}
}
