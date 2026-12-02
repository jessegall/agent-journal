<?php

declare(strict_types=1);

use App\Events\Processes\BundleActivated;
use App\Events\Processes\ClassificationRuleActivated;
use App\Events\Processes\ClassificationRuleRestored;
use App\Events\Processes\ClassificationRuleRetired;
use App\Events\Processes\EvidenceFoundInvalid;
use App\Events\Processes\EvidencePermitConsumed;
use App\Events\Processes\EvidencePermitExpired;
use App\Events\Processes\OutputChunkCommitted;
use App\Events\Processes\OutputReadAcknowledged;
use App\Events\Processes\PartRunCaptured;
use App\Events\Processes\PartRunCaptureMarked;
use App\Events\Processes\PartRunDrained;
use App\Events\Processes\PartRunLost;
use App\Events\Processes\PartRunProcessFinished;
use App\Events\Processes\PartRunSkipped;
use App\Events\Processes\PartRunSpawnFailed;
use App\Events\Processes\PartRunStarted;
use App\Events\Processes\PartRunStopped;
use App\Events\Processes\ProcessOutputMoved;
use App\Events\Processes\ProcessOutputNumbered;
use App\Events\Processes\ProcessRunConsumed;
use App\Events\Processes\ProcessRunEnded;
use App\Events\Processes\ProcessRunExecRecorded;
use App\Events\Processes\ProcessRunGroupRecorded;
use App\Events\Processes\ProcessRunLost;
use App\Events\Processes\ProcessRunMarkedStale;
use App\Events\Processes\ProcessRunOutcomeUserRevoked;
use App\Events\Processes\ProcessRunOutlasted;
use App\Events\Processes\ProcessRunSpawned;
use App\Events\Processes\ProcessRunStopped;
use App\Events\Processes\ProcessRunUpdateCounted;
use App\Events\Processes\ProcessRunWatched;
use App\Events\Processes\ProposedRuleRefused;
use App\Events\Processes\ReaderPositionAdvanced;
use App\Events\Processes\ReaderPositionFailed;
use App\Events\Processes\ReaderPositionRewound;
use App\Events\Processes\ResultReceiptSuperseded;
use App\Events\Processes\RuleActivated;
use App\Events\Processes\RuleProposalAdopted;
use App\Events\Processes\RuleProposalApproved;
use App\Events\Processes\RuleProposalCancelled;
use App\Events\Processes\RuleProposalRefusedByOwner;
use App\Events\Processes\RuleRetired;
use App\Events\Processes\RunChanged;
use App\Events\Processes\RunOutcomeRecorded;
use App\Models\Agents\Agent;
use App\Processes\Enums\CaptureStatus;
use App\Processes\Enums\RunLogicalResult;
use App\Support\ActorReference;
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
            'app/CommandRules/Commands/ApproveRuleBundle/ApproveRuleBundleHandler.php',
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
            'app/CommandRules/RuleApprovals.php',
        ],
    ],
    ProposedRuleRefused::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/CommandRules/Commands/RefuseRuleProposal/RefuseRuleProposalHandler.php',
        ],
    ],
    RuleRetired::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/CommandRules/Commands/RetireCommandRule/RetireCommandRuleHandler.php',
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
        'sample' => fn () => new ProcessOutputNumbered('run', 1),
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
