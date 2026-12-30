<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\DialogReferenceData;
use Domain\Chat\Data\Builders\NewChatFormDataBuilder;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * What a new chat can start with: the projects, accounts, profiles and images to choose from, and what is chosen at first.
 */
#[Buildable]
final class NewChatFormData extends JournalData
{
    use NewChatFormDataBuilder;

    /**
     * @param  Option<string>  $name  the name the address gave the chat; none for one its first message names
     * @param  list<AgentAccountChoiceData>  $accounts
     * @param  list<NewAgentChoiceData>  $choices  what other domains let the user choose for the agent
     * @param  NewChatStartData  $start  what is chosen at first
     * @param  list<NewChatEntryData>  $entries  other ways to start a chat, of other domains
     * @param  DialogReferenceData  $accountDialog  the dialog that adds an account
     * @param  string  $sendHref
     * @param  NewChatElsewhereData  $elsewhere  the card of a chat outside the user's own terminal
     * @param  bool  $offersLink  whether a folder on the user's machine can be linked from this page
     * @param  list<NewChatTerminalData>  $terminals  the programs a chat can start with in the user's own terminal
     * @param  bool  $asksWhere  whether the page first asks where the chat works, as its address names nothing
     */
    public function __construct(
        public readonly Option $name,
        #[DataCollectionOf(AgentAccountChoiceData::class)]
        public readonly array $accounts,
        #[DataCollectionOf(NewAgentChoiceData::class)]
        public readonly array $choices,
        public readonly NewChatStartData $start,
        #[DataCollectionOf(NewChatEntryData::class)]
        public readonly array $entries,
        public readonly DialogReferenceData $accountDialog,
        public readonly string $sendHref,
        public readonly NewChatElsewhereData $elsewhere,
        public readonly bool $asksWhere = false,
        #[DataCollectionOf(NewChatTerminalData::class)]
        public readonly array $terminals = [],
        public readonly bool $offersLink = true,
    ) {}
}
