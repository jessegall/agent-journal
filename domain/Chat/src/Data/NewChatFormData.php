<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Http\Data\CreationOptionData;
use App\Http\Data\LocalProjectStartData;
use App\Http\Data\ProjectChoiceData;
use Domain\Chat\Data\Builders\NewChatFormDataBuilder;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The new chat form: its texts, the profiles, projects and accounts to choose from, and the address it posts to.
 */
#[Buildable]
#[TypeScript]
final class NewChatFormData extends JournalData
{
    use NewChatFormDataBuilder;

    /**
     * @param  string  $title
     * @param  string  $nameLabel
     * @param  string  $namePlaceholder
     * @param  string  $profileLabel
     * @param  string  $noProfileLabel
     * @param  list<NewChatProfileData>  $profiles
     * @param  Option<string>  $defaultProfile  the profile chosen at first; none without the shipped default
     * @param  string  $projectLabel
     * @param  string  $noProjectLabel
     * @param  string  $noProjectLine  the line under No project, the first choice
     * @param  list<ProjectChoiceData>  $projects
     * @param  Option<string>  $defaultProject  the project chosen at first; none unless the page was opened for one
     * @param  string  $folderLabel
     * @param  list<CreationOptionData>  $folderOptions
     * @param  string  $busyFolderNote  why the project folder is off while another agent works in it
     * @param  string  $copyUnavailableNote  why a separate copy is off for a project without Git
     * @param  string  $agentLabel
     * @param  list<NewChatAccountData>  $accounts
     * @param  string  $modelLabel
     * @param  string  $effortLabel
     * @param  string  $noAccountText
     * @param  string  $addAccountLabel
     * @param  string  $addAccountLine
     * @param  string  $addAccountHref
     * @param  string  $startLabel
     * @param  list<LocalProjectStartData>  $localStarts  the items that start a chat for a folder on the user's machine
     * @param  Option<string>  $startedChatHref  the chat an agent started in the folder a local start linked, which the
     *                                           page opens by itself
     * @param  string  $startCommandLine  what to do with the command that starts a chat in a project on the user's machine
     * @param  string  $url
     * @param  list<NewChatNameData>  $chatNames
     * @param  string  $otherWaysLabel
     */
    public function __construct(
        public readonly string $title,
        public readonly string $nameLabel,
        public readonly string $namePlaceholder,
        public readonly string $profileLabel,
        public readonly string $noProfileLabel,
        #[DataCollectionOf(NewChatProfileData::class)]
        public readonly array $profiles,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $defaultProfile,
        public readonly string $projectLabel,
        public readonly string $noProjectLabel,
        public readonly string $noProjectLine,
        #[DataCollectionOf(ProjectChoiceData::class)]
        public readonly array $projects,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $defaultProject,
        public readonly string $folderLabel,
        #[DataCollectionOf(CreationOptionData::class)]
        public readonly array $folderOptions,
        public readonly string $busyFolderNote,
        public readonly string $copyUnavailableNote,
        public readonly string $agentLabel,
        #[DataCollectionOf(NewChatAccountData::class)]
        public readonly array $accounts,
        public readonly string $modelLabel,
        public readonly string $effortLabel,
        public readonly string $noAccountText,
        public readonly string $addAccountLabel,
        public readonly string $addAccountLine,
        public readonly string $addAccountHref,
        public readonly string $startLabel,
        #[DataCollectionOf(LocalProjectStartData::class)]
        public readonly array $localStarts,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $startedChatHref,
        public readonly string $startCommandLine,
        public readonly string $url,
        #[DataCollectionOf(NewChatNameData::class)]
        public readonly array $chatNames,
        public readonly string $otherWaysLabel,
    ) {}
}
