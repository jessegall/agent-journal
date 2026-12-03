<?php

declare(strict_types=1);

use App\Agents\Events\ContextStarted;
use App\Agents\Events\RunningToolChanged;
use App\Agents\Events\StateCommandReplied;
use App\Agents\Events\StateTypesRequested;
use App\Drivers\Events\HookCallRecorded;
use App\Drivers\Events\ToolCallFinished;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Hooks with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    ContextStarted::class => [
        'role' => EventRole::Request,
        'migrated' => false,
        'producers' => [
            'app/Drivers/Hooks/Pipes/Answer/PrepareCall.php',
        ],
    ],
    StateCommandReplied::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'app/Drivers/Hooks/Pipes/Answer/PublishHookEffects.php',
        ],
    ],
    StateTypesRequested::class => [
        'role' => EventRole::Request,
        'migrated' => false,
        'producers' => [
            'app/States/StateTypes.php',
        ],
    ],
    ToolCallFinished::class => [
        'role' => EventRole::Request,
        'migrated' => false,
        'producers' => [
            'app/Drivers/Hooks/FinishedToolCalls.php',
        ],
    ],
    HookCallRecorded::class => [
        'role' => EventRole::RowFact,
        'owner' => 'HookCall::recordFor',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new HookCallRecorded('call'),
    ],
    RunningToolChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => 'AgentRunningTool::change',
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new RunningToolChanged('agent', 'Bash npm test', true, '2026-11-28T10:00:00.000000Z'),
    ],
];
