<?php

declare(strict_types=1);

use App\Agents\Events\AgentStackClosed;
use App\Agents\Events\AgentStackFramesSaved;
use App\Agents\Events\AgentStackHeldForInvestigation;
use App\Agents\Events\AgentStackStarted;
use App\Records\Events\NumberGroupRetired;
use App\Records\Events\NumberTaken;
use App\Shell\Events\CommandReceiptCompleted;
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
        'producers' => [
            'app/States/Engine/Engine/EngineLoop.php',
        ],
    ],
    AgentStackStarted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentStackRow::startFor',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentStackStarted('stack'),
    ],
    AgentStackHeldForInvestigation::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentStackRow::holdForInvestigation',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentStackHeldForInvestigation('stack'),
    ],
    AgentStackFramesSaved::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentStackRow::saveFrames',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentStackFramesSaved('stack'),
    ],
    AgentStackClosed::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentStackRow::closeAt',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new AgentStackClosed('stack'),
    ],
    NumberTaken::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NumberGroup::takeNumber',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NumberTaken('group', 1),
    ],
    NumberGroupRetired::class => [
        'role' => EventRole::RowFact,
        'owner' => 'NumberGroup::retire',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new NumberGroupRetired('group'),
    ],
    CommandReceiptCompleted::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ShellReceipt::complete',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new CommandReceiptCompleted('receipt'),
    ],
    CommandReceiptRefused::class => [
        'role' => EventRole::RowFact,
        'owner' => 'ShellReceipt::refuse',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new CommandReceiptRefused('receipt', RefusalCode::cases()[0]),
    ],
];
