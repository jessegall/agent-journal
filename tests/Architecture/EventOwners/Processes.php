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
use App\Processes\Events\PartRunCaptured;
use App\Processes\Events\PartRunCaptureMarked;
use App\Processes\Events\PartRunDrained;
use App\Processes\Events\PartRunLost;
use App\Processes\Events\PartRunProcessFinished;
use App\Processes\Events\PartRunSkipped;
use App\Processes\Events\PartRunSpawnFailed;
use App\Processes\Events\PartRunStarted;
use App\Processes\Events\PartRunStopped;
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
        'role' => EventRole::RowFact,
        'owner' => 'ProcessRun::recordHeartbeat',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProcessRunOutlasted('run', ActorReference::ofClass(Agent::class, 'agent')),
    ],
    BundleActivated::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Shell/Commands/ApproveRuleBundle/ApproveRuleBundleHandler.php',
        ],
    ],
    EvidenceFoundInvalid::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Processes/PartAssessments.php',
        ],
    ],
    OutputChunkCommitted::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Processes/OutputRecorder.php',
        ],
    ],
    RuleActivated::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Shell/RuleApprovals.php',
        ],
    ],
    ProposedRuleRefused::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Shell/Commands/RefuseRuleProposal/RefuseRuleProposalHandler.php',
        ],
    ],
    RuleRetired::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Shell/Commands/RetireShellRule/RetireShellRuleHandler.php',
        ],
    ],
    RunChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'app/Processes/RunUpdates.php',
        ],
    ],
    RunOutcomeRecorded::class => [
        'role' => EventRole::RowFact,
        'owner' => ['RunOutcome::create', 'RunOutcome::correct'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new RunOutcomeRecorded('run', 'attempt', RunLogicalResult::Failed, false, 1),
    ],
    UnknownShellCommandAdmitted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProcessRun::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new UnknownShellCommandAdmitted('run', ActorReference::forAgent('agent'), ['acme-counter']),
    ],
    ShellCommandClassified::class => [
        'role' => EventRole::RowFact,
        'owner' => ['ShellCommandClassification::create', 'ShellCommandClassification::moveTo'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ShellCommandClassified(
            'project',
            'acme-counter',
            ShellCommandGroup::Tool,
            ActorReference::forAgent('agent'),
        ),
    ],
    ShellCommandReaderWritten::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ShellCommandClassification::writeReader',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ShellCommandReaderWritten('project', 'acme-check', ActorReference::forAgent('agent')),
    ],
    ProcessRunMarkedStale::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProcessRun::markStale',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProcessRunMarkedStale('run', 'the checkout moved'),
    ],
    ProcessRunUpdateCounted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProcessRun::nextUpdate',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProcessRunUpdateCounted('run', 1),
    ],
    ProcessRunConsumed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProcessRun::consumeFor',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProcessRunConsumed('run'),
    ],
    RunPresentationChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProcessRun::present',
        'migrated' => true,
        'producers' => [],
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
        'role' => EventRole::RowFact,
        'owner' => 'ProcessRun::watchIn',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProcessRunWatched('run'),
    ],
    ProcessRunSpawned::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProcessRun::recordSpawn',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProcessRunSpawned('run'),
    ],
    ProcessRunEnded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProcessRun::markEnded',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProcessRunEnded('run'),
    ],
    ProcessRunLost::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProcessRun::markLost',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProcessRunLost('run'),
    ],
    ProcessRunStopped::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProcessRun::markStopped',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProcessRunStopped('run', 'the user stopped it'),
    ],
    OutputReadAcknowledged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProcessRun::noteReadBy',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new OutputReadAcknowledged('run', 1),
    ],
    ProcessOutputMoved::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProcessOutput::moveOn',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProcessOutputMoved('run', 1),
    ],
    ProcessOutputNumbered::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProcessOutput::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProcessOutputNumbered('run', 1, ActorReference::forAgent('agent')),
    ],
    ProcessRunOutcomeUserRevoked::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProcessRun::revokeOutcomeUser',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProcessRunOutcomeUserRevoked('run'),
    ],
    ReaderPositionFailed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ReaderPosition::markFailed',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ReaderPositionFailed('position'),
    ],
    ReaderPositionRewound::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ReaderPosition::rewindTo',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ReaderPositionRewound('position'),
    ],
    ReaderPositionAdvanced::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ReaderPosition::advance',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ReaderPositionAdvanced('position'),
    ],
    ResultReceiptSuperseded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ResultReceipt::supersedeBy',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ResultReceiptSuperseded('receipt', 'newer'),
    ],
    ClassificationRuleRetired::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ClassificationRule::retire',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ClassificationRuleRetired('rule', 'reason'),
    ],
    EvidencePermitConsumed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'EvidencePermit::consume',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new EvidencePermitConsumed('permit', 'run'),
    ],
    EvidencePermitExpired::class => [
        'role' => EventRole::RowFact,
        'owner' => 'EvidencePermit::expire',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new EvidencePermitExpired('permit'),
    ],
    RuleProposalCancelled::class => [
        'role' => EventRole::RowFact,
        'owner' => 'RuleProposal::cancelEdition',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new RuleProposalCancelled('proposal'),
    ],
    RuleProposalAdopted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'RuleProposal::adopt',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new RuleProposalAdopted('proposal'),
    ],
    PartRunStarted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'PartRun::start',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PartRunStarted('part', 'host'),
    ],
    PartRunProcessFinished::class => [
        'role' => EventRole::RowFact,
        'owner' => 'PartRun::finishProcess',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PartRunProcessFinished('part'),
    ],
    PartRunDrained::class => [
        'role' => EventRole::RowFact,
        'owner' => 'PartRun::finishDraining',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PartRunDrained('part'),
    ],
    PartRunCaptured::class => [
        'role' => EventRole::RowFact,
        'owner' => 'PartRun::captureUpTo',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PartRunCaptured('part'),
    ],
    PartRunCaptureMarked::class => [
        'role' => EventRole::RowFact,
        'owner' => 'PartRun::markCapture',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PartRunCaptureMarked('part', CaptureStatus::cases()[0]),
    ],
    PartRunStopped::class => [
        'role' => EventRole::RowFact,
        'owner' => 'PartRun::stop',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PartRunStopped('part', 'reason'),
    ],
    PartRunLost::class => [
        'role' => EventRole::RowFact,
        'owner' => 'PartRun::lose',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PartRunLost('part'),
    ],
    PartRunSpawnFailed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'PartRun::failToSpawn',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PartRunSpawnFailed('part', 'reason'),
    ],
    PartRunSkipped::class => [
        'role' => EventRole::RowFact,
        'owner' => 'PartRun::skip',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new PartRunSkipped('part'),
    ],
    ClassificationRuleActivated::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ClassificationRule::activate',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ClassificationRuleActivated('rule'),
    ],
    ClassificationRuleRestored::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ClassificationRule::restoreFrom',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ClassificationRuleRestored('rule'),
    ],
    RuleProposalApproved::class => [
        'role' => EventRole::RowFact,
        'owner' => 'RuleProposal::approve',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new RuleProposalApproved('proposal'),
    ],
    RuleProposalRefusedByOwner::class => [
        'role' => EventRole::RowFact,
        'owner' => 'RuleProposal::markRefused',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new RuleProposalRefusedByOwner('proposal'),
    ],
    ProcessRunExecRecorded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProcessRun::recordExec',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProcessRunExecRecorded('run'),
    ],
    ProcessRunGroupRecorded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ProcessRun::recordProcessGroup',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ProcessRunGroupRecorded('run'),
    ],
];
