<?php

declare(strict_types=1);

use Domain\Chat\Events\ChatMessageChanged;
use Domain\Chat\Events\ChatStarted;
use Domain\Chat\Events\DockChanged;
use Domain\Chat\Events\DockedSourceChanged;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Chat with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    ChatStarted::class => [
        'role' => EventRole::CommandFact,
        'migrated' => false,
        'producers' => [
            'domain/Chat/src/Commands/StartChat/StartChatHandler.php',
        ],
    ],
    ChatMessageChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => ['ChatMessage::create', 'ChatMessage::reload'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new ChatMessageChanged('inbox', 'entry'),
    ],
    DockChanged::class => [
        'role' => EventRole::RowFact,
        'owner' => ['DockPlacement::create', 'DockPlacement::remove'],
        'migrated' => true,
        'producers' => [],
        'sample' => fn () => new DockChanged('conversation'),
    ],
    DockedSourceChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'producers' => [
            'domain/Chat/src/Listeners/BroadcastDockedSourceChange.php',
        ],
    ],
];
