<?php

declare(strict_types=1);

/**
 * The Processes transitions that raise facts, each called only inside a unit: a command handler, a transaction listener
 * or a model (ModelRaiseCallerTest).
 */
return [
    'ProcessOutput::moveOn',
    'ReaderPosition::markFailed',
    'ReaderPosition::rewindTo',
    'ReaderPosition::advance',
    'ResultReceipt::supersedeBy',
    'ClassificationRule::retire',
    'EvidencePermit::consume',
    'EvidencePermit::expire',
    'RuleProposal::adopt',
    'SegmentRun::start',
    'SegmentRun::finishProcess',
    'SegmentRun::finishDraining',
    'SegmentRun::captureUpTo',
    'SegmentRun::markCapture',
    'SegmentRun::stop',
    'SegmentRun::lose',
    'SegmentRun::failToSpawn',
    'SegmentRun::skip',
    'ClassificationRule::activate',
    'ClassificationRule::restoreFrom',
    'RuleProposal::approve',
];
