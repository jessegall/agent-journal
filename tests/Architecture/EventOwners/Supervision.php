<?php

declare(strict_types=1);

use App\Events\Asks\AskAccepted;
use App\Events\Asks\AskAnsweredLate;
use App\Events\Asks\AskClosed;
use App\Events\Asks\AskEscalated;
use App\Events\Asks\AskLevelAnswered;
use App\Events\Asks\AskLevelAssigned;
use App\Events\Asks\AskLevelAttentionRecorded;
use App\Events\Asks\AskLevelTurnRequestRecorded;
use App\Events\SupervisorLinks\SupervisorLinkChanged;
use App\Models\Agents\Agent;
use App\Support\ActorReference;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Supervision with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    AskLevelAssigned::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AskLevel::create',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AskLevelAssigned('ask', 'level', 'merge.ready', ActorReference::ofClass(Agent::class, 'agent')),
    ],
    AskClosed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Ask::close',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AskClosed('ask', 'merge.ready'),
    ],
    AskAccepted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Ask::accept',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AskAccepted('ask'),
    ],
    AskEscalated::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Ask::escalateTo',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AskEscalated('ask', 'main'),
    ],
    AskAnsweredLate::class => [
        'role' => EventRole::RowFact,
        'owner' => 'Ask::answerLate',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AskAnsweredLate('ask'),
    ],
    AskLevelAnswered::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AskLevel::answer',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AskLevelAnswered('ask', 'level'),
    ],
    AskLevelTurnRequestRecorded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AskLevel::recordTurnRequest',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AskLevelTurnRequestRecorded('ask', 'level', 'asked for a turn'),
    ],
    AskLevelAttentionRecorded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AskLevel::recordAttention',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AskLevelAttentionRecorded('ask', 'level', 'told'),
    ],
    SupervisorLinkChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'SupervisorLink::change',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new SupervisorLinkChanged('link'),
    ],
];
