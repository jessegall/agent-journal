<?php

declare(strict_types=1);

namespace Domain\Automation;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Settings\SettingDeclaration;
use App\Enums\Icon;
use Domain\Automation\Actions\SendMessage;
use Domain\Automation\Commands\AskForAutomation\AskForAutomationCommand;
use Domain\Automation\Commands\BeginCheck\BeginCheckCommand;
use Domain\Automation\Commands\ChangeAutomationDraft\ChangeAutomationDraftCommand;
use Domain\Automation\Commands\CheckAutomationReach\CheckAutomationReachCommand;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Commands\CreateExampleAutomations\CreateExampleAutomationsCommand;
use Domain\Automation\Commands\DecideAutomationReach\DecideAutomationReachCommand;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\DeleteAutomationDraft\DeleteAutomationDraftCommand;
use Domain\Automation\Commands\DeleteDraftsInPlace\DeleteDraftsInPlaceCommand;
use Domain\Automation\Commands\FailAutomationRun\FailAutomationRunCommand;
use Domain\Automation\Commands\FinishCheck\FinishCheckCommand;
use Domain\Automation\Commands\HandAutomationDraft\HandAutomationDraftCommand;
use Domain\Automation\Commands\MoveAutomationDraft\MoveAutomationDraftCommand;
use Domain\Automation\Commands\PerformAutomationRun\PerformAutomationRunCommand;
use Domain\Automation\Commands\PruneAutomationHistory\PruneAutomationHistoryCommand;
use Domain\Automation\Commands\ResumeAutomationRun\ResumeAutomationRunCommand;
use Domain\Automation\Commands\RunAutomation\RunAutomationCommand;
use Domain\Automation\Commands\RunAutomationDraft\RunAutomationDraftCommand;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\RunCheck\RunCheckCommand;
use Domain\Automation\Commands\StartDueCheck\StartDueCheckCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\TryAutomationRunAgain\TryAutomationRunAgainCommand;
use Domain\Automation\Commands\TurnOnAutomationDraft\TurnOnAutomationDraftCommand;
use Domain\Automation\Commands\UndoExampleAutomations\UndoExampleAutomationsCommand;
use Domain\Automation\Commands\UpdateAutomation\UpdateAutomationCommand;
use Domain\Automation\Events\AutomationDraftChanged;
use Domain\Automation\Events\AutomationDraftCreated;
use Domain\Automation\Events\AutomationHistoryPruned;
use Domain\Automation\Events\AutomationRunEnded;
use Domain\Automation\Examples\AutomationsExample;
use Domain\Automation\Http\AutomationCommandGuard;
use Domain\Automation\Http\AutomationDraftCard;
use Domain\Automation\Http\AutomationOffer;
use Domain\Automation\Http\AutomationRunMomentReader;
use Domain\Automation\Http\Cards\AutomationsCard;
use Domain\Automation\Http\ChatAutomationPage;
use Domain\Automation\Http\Extensions\NewAutomationSpotlight;
use Domain\Automation\Http\Menus\AutomationMessageMenuExtension;
use Domain\Automation\Http\Pages\AutomationDraftPage;
use Domain\Automation\Http\Pages\AutomationNewPage;
use Domain\Automation\Http\Pages\AutomationShowPage;
use Domain\Automation\Http\Pages\AutomationsIndexPage;
use Domain\Automation\Instructions\CommandSecondsPlaceholder;
use Domain\Automation\Instructions\KeptOutputPlaceholder;
use Domain\Automation\Jobs\PruneAutomationHistories;
use Domain\Automation\Jobs\StartDueAutomations;
use Domain\Automation\Jobs\StartDueChecks;
use Domain\Automation\Listeners\CheckChangedInbox;
use Domain\Automation\Listeners\DeleteDraftsOfInbox;
use Domain\Automation\Listeners\OfferDraftInChat;
use Domain\Automation\Listeners\RemovePrunedAutomationRuns;
use Domain\Automation\Listeners\ShowAutomationRun;
use Domain\Automation\Mcp\Tools\CreateAutomationDraftTool;
use Domain\Automation\Mcp\Tools\CreateAutomationTool;
use Domain\Automation\Mcp\Tools\DeleteAutomationDraftTool;
use Domain\Automation\Mcp\Tools\DeleteAutomationTool;
use Domain\Automation\Mcp\Tools\IndexAutomationDraftsTool;
use Domain\Automation\Mcp\Tools\IndexAutomationsTool;
use Domain\Automation\Mcp\Tools\ReadAutomationTool;
use Domain\Automation\Mcp\Tools\RunAutomationDraftTool;
use Domain\Automation\Mcp\Tools\RunAutomationTool;
use Domain\Automation\Mcp\Tools\SwitchAutomationTool;
use Domain\Automation\Mcp\Tools\TurnOnAutomationDraftTool;
use Domain\Automation\Mcp\Tools\UpdateAutomationDraftTool;
use Domain\Automation\Mcp\Tools\UpdateAutomationTool;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\States\AutomationRootState;
use Domain\Automation\Support\AgentCheckRunner;
use Domain\Automation\Support\CatchUpPacer;
use Domain\Automation\Support\ChatExamples;
use Domain\Automation\Support\ChatPlaceAccess;
use Domain\Automation\Support\HistoryLimit;
use Domain\Automation\Support\LookForEventTriggers;
use Domain\Automation\Support\LookForSaidWords;
use Domain\Automation\Support\WaitingDraftSource;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\Events\InboxMemberUpdated;
use Domain\Core\Inboxes\InboxesDomain;
use Override;

/**
 * The Automation domain: what the journal does by itself, at a time or when someone says something, in a record of any
 * domain.
 */
#[Registers(
    models: [
        'automation' => Automation::class,
        'automation_run' => AutomationRun::class,
        'automation_draft' => AutomationDraft::class,
    ],
    commands: [
        CreateAutomationCommand::class,
        DecideAutomationReachCommand::class,
        CheckAutomationReachCommand::class,
        UpdateAutomationCommand::class,
        SwitchAutomationCommand::class,
        DeleteAutomationCommand::class,
        RunAutomationCommand::class,
        RunAutomationNowCommand::class,
        RunCheckCommand::class,
        StartDueCheckCommand::class,
        BeginCheckCommand::class,
        FinishCheckCommand::class,
        TryAutomationRunAgainCommand::class,
        PerformAutomationRunCommand::class,
        ResumeAutomationRunCommand::class,
        FailAutomationRunCommand::class,
        PruneAutomationHistoryCommand::class,
        CreateAutomationDraftCommand::class,
        ChangeAutomationDraftCommand::class,
        MoveAutomationDraftCommand::class,
        RunAutomationDraftCommand::class,
        TurnOnAutomationDraftCommand::class,
        DeleteAutomationDraftCommand::class,
        DeleteDraftsInPlaceCommand::class,
        AskForAutomationCommand::class,
        HandAutomationDraftCommand::class,
        CreateExampleAutomationsCommand::class,
        UndoExampleAutomationsCommand::class,
    ],
    tools: [
        IndexAutomationsTool::class,
        ReadAutomationTool::class,
        CreateAutomationTool::class,
        UpdateAutomationTool::class,
        SwitchAutomationTool::class,
        RunAutomationTool::class,
        DeleteAutomationTool::class,
        IndexAutomationDraftsTool::class,
        CreateAutomationDraftTool::class,
        UpdateAutomationDraftTool::class,
        RunAutomationDraftTool::class,
        TurnOnAutomationDraftTool::class,
        DeleteAutomationDraftTool::class,
    ],
    states: [AutomationRootState::class],
    pages: [
        AutomationsIndexPage::class,
        AutomationNewPage::class,
        AutomationShowPage::class,
        AutomationDraftPage::class,
        AutomationsCard::class,
    ],
    extensions: [
        NewAutomationSpotlight::class,
        WaitingDraftSource::class,
        AgentCheckRunner::class,
        AutomationCommandGuard::class,
        LookForSaidWords::class,
        LookForEventTriggers::class,
        StartDueAutomations::class,
        StartDueChecks::class,
        PruneAutomationHistories::class,
        SendMessage::class,
        ChatExamples::class,
        ChatPlaceAccess::class,
        ChatAutomationPage::class,
        AutomationRunMomentReader::class,
        AutomationsExample::class,
        AutomationOffer::class,
        AutomationDraftCard::class,
        AutomationMessageMenuExtension::class,
        CommandSecondsPlaceholder::class,
        KeptOutputPlaceholder::class,
    ],
)]
final readonly class AutomationDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('automation.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('automation.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: [AgentsDomain::class, InboxesDomain::class], optional: [
            ChatDomain::class,
        ]);
    }

    #[Override]
    public function listeners(): array
    {
        return [
            InboxDeleted::class => [CheckChangedInbox::class, DeleteDraftsOfInbox::class],
            InboxMemberRemoved::class => [CheckChangedInbox::class],
            InboxMemberUpdated::class => [CheckChangedInbox::class],
            AutomationRunEnded::class => [ShowAutomationRun::class],
            AutomationDraftCreated::class => [OfferDraftInChat::class],
            AutomationDraftChanged::class => [OfferDraftInChat::class],
            AutomationHistoryPruned::class => [RemovePrunedAutomationRuns::class],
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
                CatchUpPacer::MINUTES_BETWEEN,
                __('automation.settings.minutes_between.label'),
                __('automation.settings.minutes_between.description'),
                1,
                __('automation.settings.minutes_between.unit'),
            ),
            SettingDeclaration::number(
                CatchUpPacer::MISSED_TIME_LIMIT,
                __('automation.settings.most_missed.label'),
                __('automation.settings.most_missed.description'),
                50,
                __('automation.settings.most_missed.unit'),
            ),
            SettingDeclaration::number(
                HistoryLimit::KEPT,
                __('automation.settings.kept_runs.label'),
                __('automation.settings.kept_runs.description'),
                100,
                __('automation.settings.kept_runs.unit'),
            ),
        ];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'automations.index',
                __('automation.page.title'),
                Icon::Effort,
                section: NavigationSection::Work,
                position: 30,
                words: [__('automation.navigation.words')],
            ),
        );
    }
}
