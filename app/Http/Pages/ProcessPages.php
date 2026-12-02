<?php

declare(strict_types=1);

namespace App\Http\Pages;

use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Data\RequestWindowData;
use App\Http\View\Processes\RequestList;
use App\Processes\Data\BundleListPartData;
use App\Processes\Data\BundleRowData;
use App\Processes\Data\ClassificationRuleRowData;
use App\Processes\Data\ExplainedNodeData;
use App\Processes\Data\ExplanationData;
use App\Processes\Data\HeldPartData;
use App\Processes\Data\PartOutputData;
use App\Processes\Data\PartSnapshotData;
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
use App\Processes\Enums\RequestSort;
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
use App\Shell\Data\ClassificationSummaryData;
use App\Shell\Data\PartSummaryData;
use App\Shell\Enums\AdmissionRefusalCode;
use App\Shell\Enums\AnalysisLimit;
use App\Shell\Enums\BindingType;
use App\Shell\Enums\ClassificationStatus;
use App\Shell\Enums\CommandClass;
use App\Shell\Enums\CommandEffect;
use App\Shell\Enums\CommandType;
use App\Shell\Enums\EmptyPolicy;
use App\Shell\Enums\EmptySelection;
use App\Shell\Enums\EvidenceSource;
use App\Shell\Enums\ExampleType;
use App\Shell\Enums\FramingType;
use App\Shell\Enums\JournalRouteType;
use App\Shell\Enums\NodeType;
use App\Shell\Enums\OperandType;
use App\Shell\Enums\Outcome;
use App\Shell\Enums\OutputEncoding;
use App\Shell\Enums\OutputRequirement;
use App\Shell\Enums\ParseOutcome;
use App\Shell\Enums\ProgressType;
use App\Shell\Enums\ProposalStatus;
use App\Shell\Enums\RedirectType;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\Enums\RequestStatus;
use App\Shell\Enums\ScopeType;
use App\Shell\Enums\StepType;
use App\Shell\Enums\StreamUse;
use App\Shell\Enums\SummaryRule;
use App\Shell\Enums\TokenType;
use App\Shell\Enums\ToolType;
use App\Shell\Enums\UnresolvedType;
use App\Shell\Enums\UnsupportedKeyword;
use App\Shell\Enums\WordPlace;
use App\Shell\Enums\WordSegmentType;

/**
 * The project owner's review of command classification: the requests by
 * state, the active and retired rules and the module bundles waiting, and one request with everything its approval
 * binds.
 */
final class ProcessPages implements NavigationProvider, TypeProvider
{
    /**
     * The command requests and the runs, found in the command palette; the design's sidebar does not draw them.
     */
    public function navigation(): array
    {
        return [
            NavigationItem::link('command-requests', 'Command requests', 'processes.command-requests', Icon::Activity)
                ->offSidebar(),
            NavigationItem::link('runs', 'Process runs', 'processes.runs', Icon::Activity)->offSidebar(),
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
            RequestList::class,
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
}
