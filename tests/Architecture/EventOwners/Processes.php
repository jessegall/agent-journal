<?php

declare(strict_types=1);

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Processes\Enums\CaptureStatus;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunPresentation;
use App\Processes\Events\EvidenceFoundInvalid;
use App\Processes\Events\OutputChunkCommitted;
use App\Processes\Events\OutputReadAcknowledged;
use App\Processes\Events\ProcessOutputMoved;
use App\Processes\Events\ProcessOutputNumbered;
use App\Processes\Events\ProcessRunConsumed;
use App\Processes\Events\ProcessRunEnded;
use App\Processes\Events\ProcessRunExecRecorded;
use App\Processes\Events\ProcessRunGroupRecorded;
use App\Processes\Events\ProcessRunLost;
use App\Processes\Events\ProcessRunMarkedStale;
use App\Processes\Events\ProcessRunOutcomeUserRevoked;
use App\Processes\Events\ProcessRunOutlasted;
use App\Processes\Events\ProcessRunSpawned;
use App\Processes\Events\ProcessRunStopped;
use App\Processes\Events\ProcessRunUpdateCounted;
use App\Processes\Events\ProcessRunWatched;
use App\Processes\Events\ReaderPositionAdvanced;
use App\Processes\Events\ReaderPositionFailed;
use App\Processes\Events\ReaderPositionRewound;
use App\Processes\Events\ResultReceiptSuperseded;
use App\Processes\Events\RunChanged;
use App\Processes\Events\RunOutcomeRecorded;
use App\Processes\Events\RunPresentationChanged;
use App\Processes\Events\SegmentRunCaptured;
use App\Processes\Events\SegmentRunCaptureMarked;
use App\Processes\Events\SegmentRunDrained;
use App\Processes\Events\SegmentRunLost;
use App\Processes\Events\SegmentRunProcessFinished;
use App\Processes\Events\SegmentRunSkipped;
use App\Processes\Events\SegmentRunSpawnFailed;
use App\Processes\Events\SegmentRunStarted;
use App\Processes\Events\SegmentRunStopped;
use App\Processes\Events\UnknownShellCommandAdmitted;
use App\Processes\Models\ProcessRun;
use App\Shell\Enums\ShellCommandGroup;
use App\Shell\Events\BundleActivated;
use App\Shell\Events\ClassificationRuleActivated;
use App\Shell\Events\ClassificationRuleRestored;
use App\Shell\Events\ClassificationRuleRetired;
use App\Shell\Events\EvidencePermitConsumed;
use App\Shell\Events\EvidencePermitExpired;
use App\Shell\Events\ProposedRuleRefused;
use App\Shell\Events\RuleActivated;
use App\Shell\Events\RuleProposalAdopted;
use App\Shell\Events\RuleProposalApproved;
use App\Shell\Events\RuleProposalCancelled;
use App\Shell\Events\RuleProposalRefusedByOwner;
use App\Shell\Events\RuleRetired;
use App\Shell\Events\ShellCommandClassified;
use App\Shell\Events\ShellCommandReaderWritten;
use App\States\Data\ChangeOrigin;
use App\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Processes with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    ProcessRunOutlasted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessRun::recordHeartbeat',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProcessRunOutlasted('run', ActorReference::ofClass(Agent::class, 'agent')),
    ],
    BundleActivated::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'builders' => [
            'app/Shell/Commands/ApproveRuleBundle/ApproveRuleBundleHandler.php',
        ],
    ],
    EvidenceFoundInvalid::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'builders' => [
            'app/Processes/SegmentAssessments.php',
        ],
    ],
    OutputChunkCommitted::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'builders' => [
            'app/Processes/OutputRecorder.php',
        ],
    ],
    RuleActivated::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'builders' => [
            'app/Shell/RuleApprovals.php',
        ],
    ],
    ProposedRuleRefused::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'builders' => [
            'app/Shell/Commands/RefuseRuleProposal/RefuseRuleProposalHandler.php',
        ],
    ],
    RuleRetired::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'builders' => [
            'app/Shell/Commands/RetireShellRule/RetireShellRuleHandler.php',
        ],
    ],
    RunChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'builders' => [
            'app/Processes/RunUpdates.php',
        ],
    ],
    RunOutcomeRecorded::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['RunOutcome::create', 'RunOutcome::correct'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new RunOutcomeRecorded('run', 'attempt', RunLogicalResult::Failed, false, 1),
    ],
    UnknownShellCommandAdmitted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessRun::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new UnknownShellCommandAdmitted('run', ActorReference::forAgent('agent'), ['acme-counter']),
    ],
    ShellCommandClassified::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['ShellCommandClassification::create', 'ShellCommandClassification::moveTo'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShellCommandClassified(
            'project',
            'acme-counter',
            ShellCommandGroup::Tool,
            ActorReference::forAgent('agent'),
        ),
    ],
    ShellCommandReaderWritten::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ShellCommandClassification::writeReader',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ShellCommandReaderWritten('project', 'acme-check', ActorReference::forAgent('agent')),
    ],
    ProcessRunMarkedStale::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessRun::markStale',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProcessRunMarkedStale('run', 'the checkout moved'),
    ],
    ProcessRunUpdateCounted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessRun::nextUpdate',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProcessRunUpdateCounted('run', 1),
    ],
    ProcessRunConsumed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessRun::consumeFor',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProcessRunConsumed('run'),
    ],
    RunPresentationChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessRun::present',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new RunPresentationChanged(
            'run',
            1,
            RunPresentation::Running,
            '2026-12-04T14:00:00.000000Z',
            ChangeOrigin::of(
                '01jzzzzzzzzzzzzzzzzzzzzzzz',
                new RecordIdentity(ProcessRun::linkType(), '01jzzzzzzzzzzzzzzzzzzzzzzz'),
                CarbonImmutable::now(),
                ActorReference::forAgent('agent'),
                null,
            ),
        ),
    ],
    ProcessRunWatched::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessRun::watchIn',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProcessRunWatched('run'),
    ],
    ProcessRunSpawned::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessRun::recordSpawn',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProcessRunSpawned('run'),
    ],
    ProcessRunEnded::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessRun::markEnded',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProcessRunEnded('run'),
    ],
    ProcessRunLost::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessRun::markLost',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProcessRunLost('run'),
    ],
    ProcessRunStopped::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessRun::markStopped',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProcessRunStopped('run', 'the user stopped it'),
    ],
    OutputReadAcknowledged::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessRun::noteReadBy',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new OutputReadAcknowledged('run', 1),
    ],
    ProcessOutputMoved::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessOutput::moveOn',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProcessOutputMoved('run', 1),
    ],
    ProcessOutputNumbered::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessOutput::create',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProcessOutputNumbered('run', 1, ActorReference::forAgent('agent')),
    ],
    ProcessRunOutcomeUserRevoked::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessRun::revokeOutcomeUser',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProcessRunOutcomeUserRevoked('run'),
    ],
    ReaderPositionFailed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ReaderPosition::markFailed',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ReaderPositionFailed('position'),
    ],
    ReaderPositionRewound::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ReaderPosition::rewindTo',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ReaderPositionRewound('position'),
    ],
    ReaderPositionAdvanced::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ReaderPosition::advance',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ReaderPositionAdvanced('position'),
    ],
    ResultReceiptSuperseded::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ResultReceipt::supersedeBy',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ResultReceiptSuperseded('receipt', 'newer'),
    ],
    ClassificationRuleRetired::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ClassificationRule::retire',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ClassificationRuleRetired('rule', 'reason'),
    ],
    EvidencePermitConsumed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'EvidencePermit::consume',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new EvidencePermitConsumed('permit', 'run'),
    ],
    EvidencePermitExpired::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'EvidencePermit::expire',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new EvidencePermitExpired('permit'),
    ],
    RuleProposalCancelled::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'RuleProposal::cancelEdition',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new RuleProposalCancelled('proposal'),
    ],
    RuleProposalAdopted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'RuleProposal::adopt',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new RuleProposalAdopted('proposal'),
    ],
    SegmentRunStarted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SegmentRun::start',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SegmentRunStarted('segment', 'host'),
    ],
    SegmentRunProcessFinished::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SegmentRun::finishProcess',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SegmentRunProcessFinished('segment'),
    ],
    SegmentRunDrained::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SegmentRun::finishDraining',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SegmentRunDrained('segment'),
    ],
    SegmentRunCaptured::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SegmentRun::captureUpTo',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SegmentRunCaptured('segment'),
    ],
    SegmentRunCaptureMarked::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SegmentRun::markCapture',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SegmentRunCaptureMarked('segment', CaptureStatus::cases()[0]),
    ],
    SegmentRunStopped::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SegmentRun::stop',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SegmentRunStopped('segment', 'reason'),
    ],
    SegmentRunLost::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SegmentRun::lose',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SegmentRunLost('segment'),
    ],
    SegmentRunSpawnFailed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SegmentRun::failToSpawn',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SegmentRunSpawnFailed('segment', 'reason'),
    ],
    SegmentRunSkipped::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'SegmentRun::skip',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new SegmentRunSkipped('segment'),
    ],
    ClassificationRuleActivated::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ClassificationRule::activate',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ClassificationRuleActivated('rule'),
    ],
    ClassificationRuleRestored::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ClassificationRule::restoreFrom',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ClassificationRuleRestored('rule'),
    ],
    RuleProposalApproved::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'RuleProposal::approve',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new RuleProposalApproved('proposal'),
    ],
    RuleProposalRefusedByOwner::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'RuleProposal::markRefused',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new RuleProposalRefusedByOwner('proposal'),
    ],
    ProcessRunExecRecorded::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessRun::recordExec',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProcessRunExecRecorded('run'),
    ],
    ProcessRunGroupRecorded::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessRun::recordProcessGroup',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ProcessRunGroupRecorded('run'),
    ],
];
