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
     * @param  list<ProjectChoiceData>  $projects
     * @param  list<StartRepositoryData>  $repositories  the repository each project opens, of those that open one
     * @param  list<AgentAccountChoiceData>  $accounts
     * @param  list<NewAgentChoiceData>  $choices  what other domains let the user choose for the agent
     * @param  NewChatStartData  $start  what is chosen at first
     * @param  Option<NewChatStartSectionData>  $startSection  extra controls supplied by the project choice source
     * @param  list<NewChatEntryData>  $entries  other ways to start a chat, of other domains
     * @param  DialogReferenceData  $accountDialog  the dialog that adds an account
     * @param  string  $sendHref
     * @param  list<ChatMachineData>  $machines  the machines of the user the chat can work on
     */
    public function __construct(
        public readonly Option $name,
        #[DataCollectionOf(ProjectChoiceData::class)]
        public readonly array $projects,
        #[DataCollectionOf(StartRepositoryData::class)]
        public readonly array $repositories,
        #[DataCollectionOf(AgentAccountChoiceData::class)]
        public readonly array $accounts,
        #[DataCollectionOf(NewAgentChoiceData::class)]
        public readonly array $choices,
        public readonly NewChatStartData $start,
        public readonly Option $startSection,
        #[DataCollectionOf(NewChatEntryData::class)]
        public readonly array $entries,
        public readonly DialogReferenceData $accountDialog,
        public readonly string $sendHref,
        #[DataCollectionOf(ChatMachineData::class)]
        public readonly array $machines = [],
    ) {}
}
