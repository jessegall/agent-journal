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
     * @param  list<AgentAccountChoiceData>  $accounts
     * @param  list<NewChatProfileData>  $profiles
     * @param  list<NewChatImageData>  $images  those with a good build
     * @param  NewChatStartData  $start  what is chosen at first
     * @param  list<LocalProjectStartData>  $localStarts  the items that start a chat for a folder on the user's machine
     * @param  bool  $isConnecting  whether the page waits on the chat a local start opens from a terminal
     * @param  string  $connectingHref  the address of the page while it waits on that chat
     * @param  Option<string>  $startedChatHref  the chat an agent started in the folder a local start linked, which the
     *                                           page opens by itself
     * @param  DialogReferenceData  $accountDialog  the dialog that adds an account
     * @param  string  $sendHref
     */
    public function __construct(
        public readonly Option $name,
        #[DataCollectionOf(ProjectChoiceData::class)]
        public readonly array $projects,
        #[DataCollectionOf(AgentAccountChoiceData::class)]
        public readonly array $accounts,
        #[DataCollectionOf(NewChatProfileData::class)]
        public readonly array $profiles,
        #[DataCollectionOf(NewChatImageData::class)]
        public readonly array $images,
        public readonly NewChatStartData $start,
        #[DataCollectionOf(LocalProjectStartData::class)]
        public readonly array $localStarts,
        public readonly bool $isConnecting,
        public readonly string $connectingHref,
        public readonly Option $startedChatHref,
        public readonly DialogReferenceData $accountDialog,
        public readonly string $sendHref,
    ) {}
}
