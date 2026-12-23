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
     * @param  Option<NewChatStartSectionData>  $startSection  extra controls supplied by the project choice source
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
        public readonly Option $startSection,
        public readonly DialogReferenceData $accountDialog,
        public readonly string $sendHref,
    ) {}
}
