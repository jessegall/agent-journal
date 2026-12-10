<?php

declare(strict_types=1);

use App\Actors\ActorReference;
use App\Processes\Models\ProcessRun;
use App\States\Data\ChangeOrigin;
use App\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Domain\Chat\Enums\RunPresentation;
use Domain\Chat\Events\ActivityMarkShown;
use Domain\Chat\Events\ChatCommandChanged;
use Domain\Chat\Events\ChatMembersChanged;
use Domain\Chat\Events\ChatMessageChanged;
use Domain\Chat\Events\ChatUnreadChanged;
use Domain\Chat\Events\DockChanged;
use Domain\Chat\Events\DockedSourceChanged;
use Domain\Chat\Events\MessagePinRemoved;
use Domain\Chat\Events\RunPresentationChanged;
use Tests\Architecture\Support\EventRole;

/**
 * The events of Chat with their role, owning transition or the files that send them.
 * Each row fact names its owning transition and a sample; every other event names the files that send it.
 * EventProducerTest fails on any producer not listed here.
 */
return [
    RunPresentationChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ProcessCard::present',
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
            ),
        ),
    ],
    ChatMessageChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['ChatMessage::create', 'ChatMessage::reload'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ChatMessageChanged('inbox', 'entry'),
    ],
    DockChanged::class => [
        'role' => EventRole::RecordFact,
        'owner' => ['DockEntry::create', 'DockEntry::remove'],
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new DockChanged('conversation'),
    ],
    DockedSourceChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'builders' => [
            'domain/Chat/src/Listeners/BroadcastDockedSourceChange.php',
        ],
    ],
    ChatUnreadChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'builders' => [
            'domain/Chat/src/Listeners/BroadcastChatUnread.php',
        ],
    ],
    ChatMembersChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'builders' => [
            'domain/Chat/src/Listeners/BroadcastChatMembers.php',
        ],
    ],
    ChatCommandChanged::class => [
        'role' => EventRole::Projection,
        'migrated' => false,
        'builders' => [
            'domain/Chat/src/Listeners/BroadcastChatCommand.php',
        ],
    ],
    ActivityMarkShown::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'ActivityMark::show',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new ActivityMarkShown('inbox', 'mark'),
    ],
    MessagePinRemoved::class => [
        'role' => EventRole::RecordFact,
        'owner' => 'MessagePin::remove',
        'migrated' => true,
        'builders' => [],
        'sample' => fn () => new MessagePinRemoved('pin', 'message'),
    ],
];
