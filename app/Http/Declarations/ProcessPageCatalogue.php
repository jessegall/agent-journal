<?php

declare(strict_types=1);

namespace App\Http\Declarations;

use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\DomainClient;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Data\RequestWindowData;
use App\Http\View\Processes\RequestList;
use App\Processes\Data\BundleListItemData;
use App\Processes\Data\BundleListSectionData;
use App\Processes\Data\ClassificationRuleListItemData;
use App\Processes\Data\ExplainedNodeData;
use App\Processes\Data\ExplanationData;
use App\Processes\Data\HeldSegmentData;
use App\Processes\Data\ProblemData;
use App\Processes\Data\ReaderProofData;
use App\Processes\Data\RequestListItemData;
use App\Processes\Data\RunListItemData;
use App\Processes\Data\RunOutcomeSummaryData;
use App\Processes\Data\RunSnapshotData;
use App\Processes\Data\RunWindowData;
use App\Processes\Data\SampleData;
use App\Processes\Data\SegmentOutputData;
use App\Processes\Data\SegmentSnapshotData;
use App\Processes\Enums\AdmissionStatus;
use App\Processes\Enums\CaptureStatus;
use App\Processes\Enums\ClaimedOutcome;
use App\Processes\Enums\InterpretationStatus;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Enums\OutputStream;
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
use App\Processes\Enums\SegmentEndType;
use App\Processes\Enums\SegmentJoin;
use App\Processes\Enums\SegmentResultType;
use App\Processes\Enums\ShellDialect;
use App\Records\Contracts\TypeProvider;
use App\Records\Enums\RecordRole;
use App\Shell\Data\ClassificationSummaryData;
use App\Shell\Data\Pages\DeclarationData;
use App\Shell\Data\ProposalData;
use App\Shell\Data\SegmentSummaryData;
use App\Shell\Enums\AdmissionRefusalCode;
use App\Shell\Enums\AnalysisLimit;
use App\Shell\Enums\BindingType;
use App\Shell\Enums\ClassificationStatus;
use App\Shell\Enums\EmptyPolicy;
use App\Shell\Enums\EmptySelection;
use App\Shell\Enums\EvidenceSource;
use App\Shell\Enums\ExampleType;
use App\Shell\Enums\FramingType;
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
use App\Shell\Enums\ShellClass;
use App\Shell\Enums\ShellEffect;
use App\Shell\Enums\ShellType;
use App\Shell\Enums\StepType;
use App\Shell\Enums\StreamUse;
use App\Shell\Enums\SummaryRule;
use App\Shell\Enums\TokenType;
use App\Shell\Enums\ToolType;
use App\Shell\Enums\UnresolvedType;
use App\Shell\Enums\UnsupportedKeyword;
use App\Shell\Enums\WordRole;
use App\Shell\Enums\WordSegmentType;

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
