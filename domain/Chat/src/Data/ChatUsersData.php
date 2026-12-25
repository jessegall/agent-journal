<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ReaderSettingData;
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
     * What an invitation does, or that there is nobody to invite.
     */
    #[Computed]
    public string $line {
        get => $this->users === [] ? __('chat.users.nobody') : __('chat.users.line');
    }

    /**
     * The label of the button that closes the dialog.
     */
    #[Computed]
    public string $closeLabel {
        get => __('core.frontend.words.close');
    }

    /**
     * @param  list<ReaderSettingData>  $users  each user with the choice of what they may do
     * @param  list<AgentAccessLineData>  $accesses  what the agents of the chat work with there
     */
    public function __construct(
        #[DataCollectionOf(ReaderSettingData::class)]
        public readonly array $users,
        #[DataCollectionOf(AgentAccessLineData::class)]
        public readonly array $accesses = [],
    ) {}
}
