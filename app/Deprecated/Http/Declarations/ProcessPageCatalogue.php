<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Declarations;

use App\Deprecated\Http\Navigation\Contracts\NavigationProvider;
use App\Deprecated\Http\Navigation\Declarations\DomainClient;
use App\Deprecated\Http\Navigation\Declarations\NavigationItem;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Http\Pages\Data\RequestWindowData;
use App\Deprecated\Http\View\Processes\RequestList;
use App\Deprecated\Processes\Data\BundleListItemData;
use App\Deprecated\Processes\Data\BundleListSectionData;
use App\Deprecated\Processes\Data\ClassificationRuleListItemData;
use App\Deprecated\Processes\Data\ExplainedNodeData;
use App\Deprecated\Processes\Data\ExplanationData;
use App\Deprecated\Processes\Data\HeldSegmentData;
use App\Deprecated\Processes\Data\ProblemData;
use App\Deprecated\Processes\Data\ReaderProofData;
use App\Deprecated\Processes\Data\RequestListItemData;
use App\Deprecated\Processes\Data\RunListItemData;
use App\Deprecated\Processes\Data\RunOutcomeSummaryData;
use App\Deprecated\Processes\Data\RunSnapshotData;
use App\Deprecated\Processes\Data\RunWindowData;
use App\Deprecated\Processes\Data\SampleData;
use App\Deprecated\Processes\Data\SegmentOutputData;
use App\Deprecated\Processes\Data\SegmentSnapshotData;
use App\Deprecated\Processes\Enums\AdmissionStatus;
use App\Deprecated\Processes\Enums\CaptureStatus;
use App\Deprecated\Processes\Enums\ClaimedOutcome;
use App\Deprecated\Processes\Enums\InterpretationStatus;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Enums\PositionPurpose;
use App\Deprecated\Processes\Enums\ProblemCode;
use App\Deprecated\Processes\Enums\RequestSort;
use App\Deprecated\Processes\Enums\ResultOutcome;
use App\Deprecated\Processes\Enums\ReviewLimit;
use App\Deprecated\Processes\Enums\RunEventType;
use App\Deprecated\Processes\Enums\RunLogicalResult;
use App\Deprecated\Processes\Enums\RunMode;
use App\Deprecated\Processes\Enums\RunRequestIntent;
use App\Deprecated\Processes\Enums\RunResultSource;
use App\Deprecated\Processes\Enums\SegmentEndType;
use App\Deprecated\Processes\Enums\SegmentJoin;
use App\Deprecated\Processes\Enums\SegmentResultType;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Records\Contracts\TypeProvider;
use App\Deprecated\Records\Enums\RecordRole;
use App\Deprecated\Shell\Data\ClassificationSummaryData;
use App\Deprecated\Shell\Data\Pages\DeclarationData;
use App\Deprecated\Shell\Data\ProposalData;
use App\Deprecated\Shell\Data\SegmentSummaryData;
use App\Deprecated\Shell\Enums\AdmissionRefusalCode;
use App\Deprecated\Shell\Enums\AnalysisLimit;
use App\Deprecated\Shell\Enums\BindingType;
use App\Deprecated\Shell\Enums\ClassificationStatus;
use App\Deprecated\Shell\Enums\EmptyPolicy;
use App\Deprecated\Shell\Enums\EmptySelection;
use App\Deprecated\Shell\Enums\EvidenceSource;
use App\Deprecated\Shell\Enums\ExampleType;
use App\Deprecated\Shell\Enums\FramingType;
use App\Deprecated\Shell\Enums\NodeType;
use App\Deprecated\Shell\Enums\OperandType;
use App\Deprecated\Shell\Enums\Outcome;
use App\Deprecated\Shell\Enums\OutputEncoding;
use App\Deprecated\Shell\Enums\OutputRequirement;
use App\Deprecated\Shell\Enums\ParseOutcome;
use App\Deprecated\Shell\Enums\ProgressType;
use App\Deprecated\Shell\Enums\ProposalStatus;
use App\Deprecated\Shell\Enums\RedirectType;
use App\Deprecated\Shell\Enums\RequestPauseReason;
use App\Deprecated\Shell\Enums\RequestStatus;
use App\Deprecated\Shell\Enums\ScopeType;
use App\Deprecated\Shell\Enums\ShellClass;
use App\Deprecated\Shell\Enums\ShellEffect;
use App\Deprecated\Shell\Enums\ShellType;
use App\Deprecated\Shell\Enums\StepType;
use App\Deprecated\Shell\Enums\StreamUse;
use App\Deprecated\Shell\Enums\SummaryRule;
use App\Deprecated\Shell\Enums\TokenType;
use App\Deprecated\Shell\Enums\ToolType;
use App\Deprecated\Shell\Enums\UnresolvedType;
use App\Deprecated\Shell\Enums\UnsupportedKeyword;
use App\Deprecated\Shell\Enums\WordRole;
use App\Deprecated\Shell\Enums\WordSegmentType;

/**
 * The project owner's review of command classification: the requests by
 * state, the active and retired rules and the module bundles waiting, and one request with everything its approval
 * binds.
 *
 * @deprecated
 */
final class ProcessPageCatalogue implements NavigationProvider, TypeProvider
{
    /**
     * The command requests and the runs, found in the command palette; the design's sidebar does not draw them.
     */
    public function navigation(): array
    {
        return [
            NavigationItem::link('shell-requests', 'Shell requests', 'processes.shell-requests', Icon::Activity)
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
            BundleListSectionData::class,
            BundleListItemData::class,
            ClassificationRuleListItemData::class,
            ClassificationSummaryData::class,
            DeclarationData::class,
            ExplainedNodeData::class,
            ExplanationData::class,
            HeldSegmentData::class,
            SegmentOutputData::class,
            SegmentSnapshotData::class,
            SegmentSummaryData::class,
            ProblemData::class,
            ProposalData::class,
            ReaderProofData::class,
            RequestListItemData::class,
            RequestList::class,
            RequestSort::class,
            RequestWindowData::class,
            RunOutcomeSummaryData::class,
            RunListItemData::class,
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
            ShellClass::class,
            ShellEffect::class,
            ShellType::class,
            EmptyPolicy::class,
            EmptySelection::class,
            EvidenceSource::class,
            ExampleType::class,
            FramingType::class,
            InterpretationStatus::class,
            LifecycleStatus::class,
            NodeType::class,
            OperandType::class,
            Outcome::class,
            OutputEncoding::class,
            OutputRequirement::class,
            OutputStream::class,
            ParseOutcome::class,
            SegmentEndType::class,
            SegmentJoin::class,
            SegmentResultType::class,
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
            WordRole::class,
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
