<?php

declare(strict_types=1);

namespace App\Pages;

use App\Agents\Drivers\Contracts\NativePartProvider;
use App\CommandRules\Enums\AdmissionRefusalCode;
use App\CommandRules\Enums\AnalysisLimit;
use App\CommandRules\Enums\BindingType;
use App\CommandRules\Enums\ClassificationStatus;
use App\CommandRules\Enums\CommandClass;
use App\CommandRules\Enums\CommandEffect;
use App\CommandRules\Enums\CommandType;
use App\CommandRules\Enums\EmptyPolicy;
use App\CommandRules\Enums\EmptySelection;
use App\CommandRules\Enums\EvidenceSource;
use App\CommandRules\Enums\ExampleType;
use App\CommandRules\Enums\FramingType;
use App\CommandRules\Enums\JournalRouteType;
use App\CommandRules\Enums\NodeType;
use App\CommandRules\Enums\OperandType;
use App\CommandRules\Enums\Outcome;
use App\CommandRules\Enums\OutputEncoding;
use App\CommandRules\Enums\OutputRequirement;
use App\CommandRules\Enums\ParseOutcome;
use App\CommandRules\Enums\ProgressType;
use App\CommandRules\Enums\ProposalStatus;
use App\CommandRules\Enums\RedirectType;
use App\CommandRules\Enums\RequestPauseReason;
use App\CommandRules\Enums\RequestStatus;
use App\CommandRules\Enums\ScopeType;
use App\CommandRules\Enums\StepType;
use App\CommandRules\Enums\StreamUse;
use App\CommandRules\Enums\SummaryRule;
use App\CommandRules\Enums\TokenType;
use App\CommandRules\Enums\ToolType;
use App\CommandRules\Enums\UnresolvedType;
use App\CommandRules\Enums\UnsupportedKeyword;
use App\CommandRules\Enums\WordPlace;
use App\CommandRules\Enums\WordSegmentType;
use App\Data\Pages\RequestWindowData;
use App\Declarations\Page;
use App\Declarations\PageActions;
use App\Http\Components\Component\Component;
use App\Http\Controllers\ApproveBundlePageController;
use App\Http\Controllers\ApproveProposalPageController;
use App\Http\Controllers\ApproveSamplePageController;
use App\Http\Controllers\CleanRunPageController;
use App\Http\Controllers\RefuseProposalPageController;
use App\Http\Controllers\RestoreRulePageController;
use App\Http\Controllers\RetireRulePageController;
use App\Http\Controllers\StopRunPageController;
use App\Http\Controllers\VerifyRestoredOutputPageController;
use App\Http\Pages\ProcessRuns\Index as RunListPageData;
use App\Http\Pages\ProcessRuns\IndexBuilder as RunListPageBuilder;
use App\Http\Pages\ProcessRuns\Outcome as RunOutcomePageData;
use App\Http\Pages\ProcessRuns\OutcomeBuilder as RunOutcomePageBuilder;
use App\Http\Pages\ProcessRuns\Partials\RunView;
use App\Http\Pages\ProcessRuns\Show as RunPageData;
use App\Http\Pages\ProcessRuns\ShowBuilder as RunPageBuilder;
use App\Http\Pages\Requests\Enums\RequestSort;
use App\Http\Pages\Requests\Index;
use App\Http\Pages\Requests\IndexBuilder;
use App\Http\Pages\Requests\Partials\BundleApprovals;
use App\Http\Pages\Requests\Partials\RequestTable;
use App\Http\Pages\Requests\Partials\RequestTableViewData;
use App\Http\Pages\Requests\Partials\RequestWindow;
use App\Http\Pages\Requests\Partials\Rules;
use App\Http\Pages\Requests\Partials\TableKeys;
use App\Http\Pages\Requests\Resolvers\BundleApprovalsReader;
use App\Http\Pages\Requests\Resolvers\RequestTableInput;
use App\Http\Pages\Requests\Resolvers\RequestTableSlotReader;
use App\Http\Pages\Requests\Resolvers\RulesReader;
use App\Http\Pages\Requests\Show as RequestPageData;
use App\Http\Pages\Requests\ShowBuilder as RequestPageBuilder;
use App\Navigation\Contracts\PageProvider;
use App\Navigation\Declarations\DomainClient;
use App\Navigation\Enums\Icon;
use App\Processes\Data\BundleListPartData;
use App\Processes\Data\BundleRowData;
use App\Processes\Data\ClassificationRuleRowData;
use App\Processes\Data\ClassificationSummaryData;
use App\Processes\Data\ExplainedNodeData;
use App\Processes\Data\ExplanationData;
use App\Processes\Data\HeldPartData;
use App\Processes\Data\PartOutputData;
use App\Processes\Data\PartSnapshotData;
use App\Processes\Data\PartSummaryData;
use App\Processes\Data\ProblemData;
use App\Processes\Data\ReaderProofData;
use App\Processes\Data\RequestRowData;
use App\Processes\Data\RunOutcomeSummaryData;
use App\Processes\Data\RunRowData;
use App\Processes\Data\RunSnapshotData;
use App\Processes\Data\RunWindowData;
use App\Processes\Data\SampleData;
use App\Processes\Enums\AdmissionStatus;
use App\Processes\Enums\CaptureStatus;
use App\Processes\Enums\ClaimedOutcome;
use App\Processes\Enums\InterpretationStatus;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Enums\OutputStream;
use App\Processes\Enums\PartEndType;
use App\Processes\Enums\PartJoin;
use App\Processes\Enums\PartResultType;
use App\Processes\Enums\PositionPurpose;
use App\Processes\Enums\ProblemCode;
use App\Processes\Enums\ResultOutcome;
use App\Processes\Enums\ReviewLimit;
use App\Processes\Enums\RunEventType;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunMode;
use App\Processes\Enums\RunRequestIntent;
use App\Processes\Enums\RunResultSource;
use App\Processes\Enums\ShellDialect;
use App\Profiles\Data\Pages\DeclarationData;
use App\Profiles\Data\ProposalData;
use App\Records\Contracts\TypeProvider;
use App\Records\Enums\RecordRole;
use App\Web\Declarations\ComponentSlot;
use App\Web\Declarations\TableSlot;

/**
 * The project owner's review of command classification: the requests by
 * state, the active and retired rules and the module bundles waiting, and one request with everything its approval
 * binds.
 */
final class ProcessPages implements NativePartProvider, PageProvider, TypeProvider
{
    /**
     * The native parts the process layouts mount: the bundle activations of the review list, one request's review and
     * one run's live cards with their streamed output.
     *
     * @return list<class-string<Component>>
     */
    public function nativeParts(): array
    {
        return [
            RequestWindow::class,
            RunView::class,
        ];
    }

    public function pages(): array
    {
        return [
            $this->listPage(),
            $this->requestPage(),
            $this->runsPage(),
            $this->runPage(),
            $this->runOutcomePage(),
        ];
    }

    /**
     * The data classes and enums these pages own, generated in the processes module.
     */
    public function types(): array
    {
        return [
            BundleListPartData::class,
            BundleRowData::class,
            ClassificationRuleRowData::class,
            ClassificationSummaryData::class,
            DeclarationData::class,
            ExplainedNodeData::class,
            ExplanationData::class,
            HeldPartData::class,
            PartOutputData::class,
            PartSnapshotData::class,
            PartSummaryData::class,
            ProblemData::class,
            ProposalData::class,
            ReaderProofData::class,
            RequestRowData::class,
            RequestTableViewData::class,
            RequestTableInput::class,
            TableKeys::class,
            RequestSort::class,
            RequestWindowData::class,
            RunOutcomeSummaryData::class,
            RunRowData::class,
            RunSnapshotData::class,
            RunWindowData::class,
            SampleData::class,
            AdmissionRefusalCode::class,
            AdmissionStatus::class,
            AnalysisLimit::class,
            ResultOutcome::class,
            BindingType::class,
            CaptureStatus::class,
            ClaimedOutcome::class,
            ClassificationStatus::class,
            CommandClass::class,
            CommandEffect::class,
            CommandType::class,
            EmptyPolicy::class,
            EmptySelection::class,
            EvidenceSource::class,
            ExampleType::class,
            FramingType::class,
            InterpretationStatus::class,
            JournalRouteType::class,
            LifecycleStatus::class,
            NodeType::class,
            OperandType::class,
            Outcome::class,
            OutputEncoding::class,
            OutputRequirement::class,
            OutputStream::class,
            ParseOutcome::class,
            PartEndType::class,
            PartJoin::class,
            PartResultType::class,
            PositionPurpose::class,
            ProblemCode::class,
            ProgressType::class,
            ProposalStatus::class,
            RecordRole::class,
            RedirectType::class,
            RequestPauseReason::class,
            RequestStatus::class,
            ReviewLimit::class,
            RunEventType::class,
            RunLogicalResult::class,
            RunMode::class,
            RunRequestIntent::class,
            RunResultSource::class,
            ScopeType::class,
            ShellDialect::class,
            StepType::class,
            StreamUse::class,
            SummaryRule::class,
            TokenType::class,
            ToolType::class,
            UnresolvedType::class,
            UnsupportedKeyword::class,
            WordPlace::class,
            WordSegmentType::class,
        ];
    }

    /**
     * The processes pages under their own key, processes, as checked with the domains' declarations.
     */
    public function declarations(): DomainClient
    {
        return DomainClient::ofCore($this, 'Processes', 'processes');
    }

    private function listPage(): Page
    {
        return Page::build()
            ->key('command-requests')
            ->title('Command review')
            ->icon(Icon::Rules)
            ->pageType(Index::class)
            ->pageBuilder(IndexBuilder::class)
            ->declaredLayout()
            ->finish()
            ->withComponentSlots(
                new ComponentSlot(
                    'requests',
                    'review_requests',
                    RequestTable::class,
                    RequestTableSlotReader::class,
                    new TableSlot(25, 10_000, 'requests_search', 'requests_status', 'requests_sort', 'requests_page'),
                ),
                new ComponentSlot('rules', 'review_rules', Rules::class, RulesReader::class),
                new ComponentSlot('bundles', 'review_bundles', BundleApprovals::class, BundleApprovalsReader::class),
            )
            ->actions(fn (PageActions $actions) => $actions
                ->post('bundles/approval', ApproveBundlePageController::class, 'approve-rule-bundle'));
    }

    private function requestPage(): Page
    {
        return Page::build()
            ->key('command-request')
            ->title('Command request')
            ->icon(Icon::Rules)
            ->pageType(RequestPageData::class)
            ->pageBuilder(RequestPageBuilder::class)
            ->declaredLayout()
            ->finish()
            ->at('requests/{request}')
            ->actions(fn (PageActions $actions) => $actions
                ->post('requests/{request}/sample-approval', ApproveSamplePageController::class, 'approve-sample')
                ->post('proposals/{proposal}/approval', ApproveProposalPageController::class, 'approve-proposal')
                ->post('proposals/{proposal}/rejection', RefuseProposalPageController::class, 'reject-proposal')
                ->post('rules/{rule}/retirement', RetireRulePageController::class, 'retire-rule')
                ->post('rules/{rule}/restoration', RestoreRulePageController::class, 'restore-rule'));
    }

    private function runsPage(): Page
    {
        return Page::build()
            ->key('runs')
            ->title('Runs')
            ->icon(Icon::Rules)
            ->pageType(RunListPageData::class)
            ->pageBuilder(RunListPageBuilder::class)
            ->declaredLayout()
            ->finish()->at('runs');
    }

    private function runOutcomePage(): Page
    {
        return Page::build()
            ->key('run-outcome')
            ->title('Run outcome')
            ->icon(Icon::Rules)
            ->pageType(RunOutcomePageData::class)
            ->pageBuilder(RunOutcomePageBuilder::class)
            ->declaredLayout()
            ->finish()->at('runs/{run}/outcome');
    }

    private function runPage(): Page
    {
        return Page::build()
            ->key('run')
            ->title('Run')
            ->icon(Icon::Rules)
            ->pageType(RunPageData::class)
            ->pageBuilder(RunPageBuilder::class)
            ->declaredLayout()
            ->finish()
            ->at('runs/{run}')
            ->actions(fn (PageActions $actions) => $actions
                ->post('runs/{run}/stop', StopRunPageController::class, 'stop-run')
                ->post('runs/{run}/clean', CleanRunPageController::class, 'clean-run')
                ->post(
                    'runs/{run}/restored-output-check',
                    VerifyRestoredOutputPageController::class,
                    'verify-restored-output',
                ));
    }
}
