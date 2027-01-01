<?php

declare(strict_types=1);

namespace Domain\Artifacts;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use App\Events\ActorLeft;
use App\Http\AppContext\Contracts\SharedPropsProvider;
use Domain\Artifacts\Commands\ApproveDesignSystemRules\ApproveDesignSystemRulesCommand;
use Domain\Artifacts\Commands\AskToPlay\AskToPlayCommand;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Commands\ChooseProjectDesignSystem\ChooseProjectDesignSystemCommand;
use Domain\Artifacts\Commands\ClaimPlayingFile\ClaimPlayingFileCommand;
use Domain\Artifacts\Commands\ClaimStillScreens\ClaimStillScreensCommand;
use Domain\Artifacts\Commands\CreateArtifact\CreateArtifactCommand;
use Domain\Artifacts\Commands\DeferArtifactFileRemoval\DeferArtifactFileRemovalCommand;
use Domain\Artifacts\Commands\DeleteArtifact\DeleteArtifactCommand;
use Domain\Artifacts\Commands\EndArtifactLink\EndArtifactLinkCommand;
use Domain\Artifacts\Commands\EndArtifactLinks\EndArtifactLinksCommand;
use Domain\Artifacts\Commands\EndArtifactProgress\EndArtifactProgressCommand;
use Domain\Artifacts\Commands\FailArtifactRelease\FailArtifactReleaseCommand;
use Domain\Artifacts\Commands\FinishArtifactRelease\FinishArtifactReleaseCommand;
use Domain\Artifacts\Commands\ForgetLinkSecret\ForgetLinkSecretCommand;
use Domain\Artifacts\Commands\GiveBackStillScreens\GiveBackStillScreensCommand;
use Domain\Artifacts\Commands\ImportDesignSystem\ImportDesignSystemCommand;
use Domain\Artifacts\Commands\IssueArtifactLink\IssueArtifactLinkCommand;
use Domain\Artifacts\Commands\MarkVisitorCommentsNoticed\MarkVisitorCommentsNoticedCommand;
use Domain\Artifacts\Commands\PauseArtifactLinks\PauseArtifactLinksCommand;
use Domain\Artifacts\Commands\PrepareArtifactRelease\PrepareArtifactReleaseCommand;
use Domain\Artifacts\Commands\PreviewArtifactRelease\PreviewArtifactReleaseCommand;
use Domain\Artifacts\Commands\PublishArtifact\PublishArtifactCommand;
use Domain\Artifacts\Commands\RecordPlayingFile\RecordPlayingFileCommand;
use Domain\Artifacts\Commands\RecordStillScreens\RecordStillScreensCommand;
use Domain\Artifacts\Commands\RemakeStillScreens\RemakeStillScreensCommand;
use Domain\Artifacts\Commands\RemoveAllVisitorComments\RemoveAllVisitorCommentsCommand;
use Domain\Artifacts\Commands\RemoveArtifactFiles\RemoveArtifactFilesCommand;
use Domain\Artifacts\Commands\RemoveVisitorComment\RemoveVisitorCommentCommand;
use Domain\Artifacts\Commands\RenameArtifact\RenameArtifactCommand;
use Domain\Artifacts\Commands\RenewArtifactLinkLease\RenewArtifactLinkLeaseCommand;
use Domain\Artifacts\Commands\ReportBrokenScreens\ReportBrokenScreensCommand;
use Domain\Artifacts\Commands\ReserveArtifactFiles\ReserveArtifactFilesCommand;
use Domain\Artifacts\Commands\ReserveImportedFiles\ReserveImportedFilesCommand;
use Domain\Artifacts\Commands\RestoreArtifactVersion\RestoreArtifactVersionCommand;
use Domain\Artifacts\Commands\SearchForInteractions\SearchForInteractionsCommand;
use Domain\Artifacts\Commands\SendVisitorComment\SendVisitorCommentCommand;
use Domain\Artifacts\Commands\SettleArtifactFileRemovals\SettleArtifactFileRemovalsCommand;
use Domain\Artifacts\Commands\SweepArtifactLinks\SweepArtifactLinksCommand;
use Domain\Artifacts\Commands\SwitchVisitorComments\SwitchVisitorCommentsCommand;
use Domain\Artifacts\Commands\SwitchVisitorPlay\SwitchVisitorPlayCommand;
use Domain\Artifacts\Commands\TakePlayTicket\TakePlayTicketCommand;
use Domain\Artifacts\Commands\TryStillScreenAgain\TryStillScreenAgainCommand;
use Domain\Artifacts\Commands\UseDesignSystemVersion\UseDesignSystemVersionCommand;
use Domain\Artifacts\Data\ArtifactPreviewsPropsData;
use Domain\Artifacts\Http\ArtifactCard;
use Domain\Artifacts\Http\ArtifactCommentsLink;
use Domain\Artifacts\Http\Pages\ArtifactCommentsPage;
use Domain\Artifacts\Http\Pages\ArtifactShowPage;
use Domain\Artifacts\Http\Pages\ArtifactsIndexPage;
use Domain\Artifacts\Http\Pages\ArtifactSourcePage;
use Domain\Artifacts\Http\Pages\ArtifactVersionPage;
use Domain\Artifacts\Http\Pages\ArtifactVersionsPage;
use Domain\Artifacts\Http\Pages\DesignSystemNewPage;
use Domain\Artifacts\Http\Pages\SystemComponentPage;
use Domain\Artifacts\Http\Pages\SystemComponentsPage;
use Domain\Artifacts\Http\Pages\SystemRulesPage;
use Domain\Artifacts\Http\Pages\SystemStylesPage;
use Domain\Artifacts\Http\Projects\ProjectDesignSystemPart;
use Domain\Artifacts\Http\Settings\DesignSystemSettingsBlock;
use Domain\Artifacts\Http\Support\ArtifactShareSection;
use Domain\Artifacts\Jobs\NoticeVisitorComments;
use Domain\Artifacts\Jobs\ResumeInteractionSearches;
use Domain\Artifacts\Jobs\ResumeStillScreens;
use Domain\Artifacts\Jobs\SweepArtifactFiles;
use Domain\Artifacts\Jobs\SweepArtifactFolders;
use Domain\Artifacts\Jobs\SweepArtifactLinks;
use Domain\Artifacts\Jobs\SweepHeldArtifactFiles;
use Domain\Artifacts\Listeners\EndLinksOfDepartedUser;
use Domain\Artifacts\Listeners\EndProgressOfStoppedAgent;
use Domain\Artifacts\Listeners\SettleProgressAtTurnEnd;
use Domain\Artifacts\Support\ArtifactOtherLinks;
use Domain\Artifacts\Listeners\PauseLinksWhenPublicLinksGoOff;
use Domain\Artifacts\Mcp\Tools\CreateArtifactTool;
use Domain\Artifacts\Mcp\Tools\IndexArtifactsTool;
use Domain\Artifacts\Mcp\Tools\IndexDesignSystemsTool;
use Domain\Artifacts\Mcp\Tools\PublishArtifactTool;
use Domain\Artifacts\Mcp\Tools\ReadArtifactTool;
use Domain\Artifacts\Mcp\Tools\SearchDesignSystemsTool;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\States\ArtifactsRootState;
use Domain\Artifacts\States\RepairScreensState;
use Domain\Artifacts\Support\ArtifactLinkLeaseKeeper;
use Domain\Artifacts\Support\ProjectNames;
use Domain\Artifacts\Support\ScreenPages;
use Domain\Artifacts\Support\StillRules;
use Domain\Artifacts\Support\VisitorOriginReader;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\AgentDismissed;
use Domain\Core\Agents\Events\AgentDroppedOut;
use Domain\Core\Agents\Events\AgentGivenUp;
use Domain\Core\Agents\Events\AgentStopRequested;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Projects\ProjectsDomain;
use Domain\Screenshots\ScreenshotsDomain;
use Domain\Tags\TagsDomain;
use Override;

/**
 * The Artifacts domain: designs and reports an agent makes, private until shared.
 */
#[Registers(
    models: ['artifact' => Artifact::class],
    pages: [
        ArtifactsIndexPage::class,
        DesignSystemNewPage::class,
        ArtifactShowPage::class,
        ArtifactVersionPage::class,
        SystemStylesPage::class,
        SystemComponentsPage::class,
        SystemComponentPage::class,
        SystemRulesPage::class,
        ArtifactSourcePage::class,
        ArtifactVersionsPage::class,
        ArtifactCommentsPage::class,
    ],
    tools: [
        CreateArtifactTool::class,
        PublishArtifactTool::class,
        ReadArtifactTool::class,
        IndexArtifactsTool::class,
        IndexDesignSystemsTool::class,
        SearchDesignSystemsTool::class,
    ],
    commands: [
        CreateArtifactCommand::class,
        RenameArtifactCommand::class,
        DeleteArtifactCommand::class,
        ReserveArtifactFilesCommand::class,
        ReserveImportedFilesCommand::class,
        ImportDesignSystemCommand::class,
        PublishArtifactCommand::class,
        RestoreArtifactVersionCommand::class,
        RemakeStillScreensCommand::class,
        TryStillScreenAgainCommand::class,
        ReportBrokenScreensCommand::class,
        RemoveArtifactFilesCommand::class,
        DeferArtifactFileRemovalCommand::class,
        SettleArtifactFileRemovalsCommand::class,
        ClaimStillScreensCommand::class,
        RecordStillScreensCommand::class,
        GiveBackStillScreensCommand::class,
        ChooseJournalDesignSystemCommand::class,
        ChooseProjectDesignSystemCommand::class,
        UseDesignSystemVersionCommand::class,
        ApproveDesignSystemRulesCommand::class,
        PrepareArtifactReleaseCommand::class,
        IssueArtifactLinkCommand::class,
        EndArtifactLinkCommand::class,
        EndArtifactLinksCommand::class,
        PauseArtifactLinksCommand::class,
        RenewArtifactLinkLeaseCommand::class,
        SweepArtifactLinksCommand::class,
        ForgetLinkSecretCommand::class,
        FinishArtifactReleaseCommand::class,
        FailArtifactReleaseCommand::class,
        AskToPlayCommand::class,
        ClaimPlayingFileCommand::class,
        RecordPlayingFileCommand::class,
        TakePlayTicketCommand::class,
        SearchForInteractionsCommand::class,
        SwitchVisitorCommentsCommand::class,
        SwitchVisitorPlayCommand::class,
        PreviewArtifactReleaseCommand::class,
        SendVisitorCommentCommand::class,
        RemoveVisitorCommentCommand::class,
        RemoveAllVisitorCommentsCommand::class,
        MarkVisitorCommentsNoticedCommand::class,
        EndArtifactProgressCommand::class,
    ],
    states: [ArtifactsRootState::class, RepairScreensState::class],
    extensions: [
        StillRules::class,
        ArtifactVersion::class,
        SweepArtifactFiles::class,
        SweepArtifactFolders::class,
        ResumeStillScreens::class,
        ResumeInteractionSearches::class,
        ProjectNames::class,
        DesignSystemSettingsBlock::class,
        ProjectDesignSystemPart::class,
        ArtifactCard::class,
        ArtifactCommentsLink::class,
        ArtifactShareSection::class,
        ArtifactOtherLinks::class,
        ArtifactLinkLeaseKeeper::class,
        SweepArtifactLinks::class,
        SweepHeldArtifactFiles::class,
        NoticeVisitorComments::class,
        VisitorOriginReader::class,
        ScreenPages::class,
    ],
)]
final readonly class ArtifactsDomain implements Domain, SharedPropsProvider
{
    #[Override]
    public function title(): string
    {
        return __('artifacts.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('artifacts.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [AgentsDomain::class, InboxesDomain::class],
            optional: [
                ChatDomain::class,
                CommentsDomain::class,
                ProjectsDomain::class,
                ScreenshotsDomain::class,
                TagsDomain::class,
            ],
        );
    }

    #[Override]
    public function listeners(): array
    {
        return [
            ActorLeft::class => [EndLinksOfDepartedUser::class],
            HookCalled::class => [SettleProgressAtTurnEnd::class],
            DriverRunEnded::class => [SettleProgressAtTurnEnd::class],
            BackgroundProcessEnded::class => [SettleProgressAtTurnEnd::class],
            DriverRunStopRequested::class => [EndProgressOfStoppedAgent::class],
            AgentStopRequested::class => [EndProgressOfStoppedAgent::class],
            AgentDroppedOut::class => [EndProgressOfStoppedAgent::class],
            AgentGivenUp::class => [EndProgressOfStoppedAgent::class],
            AgentDismissed::class => [EndProgressOfStoppedAgent::class],
            AgentDeleted::class => [EndProgressOfStoppedAgent::class],
            SettingUpdated::class => [PauseLinksWhenPublicLinksGoOff::class],
        ];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    #[Override]
    public function settings(): array
    {
        return [
            SettingDeclaration::number(
                ArtifactFile::ROOM_SETTING,
                __('artifacts.settings.label.room'),
                __('artifacts.settings.description.room'),
                5_120,
                __('artifacts.settings.unit.megabytes'),
            ),
            SettingDeclaration::number(
                RepairScreensState::TOOL_USES_PER_REMINDER,
                __('artifacts.settings.label.screen_reminder'),
                __('artifacts.settings.description.screen_reminder'),
                10,
                __('artifacts.settings.unit.tool_uses'),
            ),
            SettingDeclaration::number(
                ArtifactVersion::KEPT_EACH,
                __('artifacts.settings.label.versions_each'),
                __('artifacts.settings.description.versions_each'),
                20,
                __('artifacts.settings.unit.versions'),
            ),
            SettingDeclaration::number(
                ArtifactVersion::KEPT,
                __('artifacts.settings.label.versions'),
                __('artifacts.settings.description.versions'),
                2_000,
                __('artifacts.settings.unit.versions'),
            ),
        ];
    }

    #[Override]
    public function sharedProps(): array
    {
        return [ArtifactPreviewsPropsData::class];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'artifacts.index',
                __('artifacts.navigation.label'),
                Icon::Layers,
                section: NavigationSection::Knowledge,
                position: 25,
            ),
        );
    }
}
