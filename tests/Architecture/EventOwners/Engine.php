<?php

declare(strict_types=1);

use App\Agents\Events\AgentStackClosed;
use App\Agents\Events\AgentStackFramesSaved;
use App\Agents\Events\AgentStackHeldForInvestigation;
use App\Agents\Events\AgentStackStarted;
use App\Records\Events\NumberGroupRetired;
use App\Records\Events\NumberTaken;
use App\Shell\Events\CommandReceiptCompleted;
use App\Shell\Events\CommandReceiptExpired;
use App\Shell\Events\CommandReceiptRefused;
use App\States\Engine\Enums\RefusalCode;
use App\States\Events\EngineTicked;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Engine with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    EngineTicked::class => [
        'role' => EventRole::Infrastructure,
        'migrated' => false,
        'builders' => [
            'app/States/Engine/Engine/EngineLoop.php',
        ],
    ],
    AgentStackStarted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentStackRecord::startFor',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentStackStarted('stack'),
    ],
    AgentStackHeldForInvestigation::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentStackRecord::holdForInvestigation',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentStackHeldForInvestigation('stack'),
    ],
    AgentStackFramesSaved::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentStackRecord::saveFrames',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentStackFramesSaved('stack'),
    ],
    AgentStackClosed::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'AgentStackRecord::closeAt',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new AgentStackClosed('stack'),
    ],
    NumberTaken::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'NumberGroup::takeNumber',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new NumberTaken('group', 1),
    ],
    NumberGroupRetired::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'NumberGroup::retire',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new NumberGroupRetired('group'),
    ],
    CommandReceiptCompleted::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ShellReceipt::complete',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new CommandReceiptCompleted('receipt'),
    ],
    CommandReceiptRefused::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ShellReceipt::refuse',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new CommandReceiptRefused('receipt', RefusalCode::cases()[0]),
    ],
    CommandReceiptExpired::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ShellReceipt::expire',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new CommandReceiptExpired('receipt'),
    ],
];
