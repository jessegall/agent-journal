<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Enums\PageData;
use App\Http\Events\AgentActivityChanged;
use App\Http\Events\InboxAccessEnded;
use App\Http\Events\PageChanged;
use App\Http\Events\RunOutputChanged;

/**
 * The events a page property typed LiveProp is read again on, named in its Resolver attribute's `live`.
 */
final readonly class LiveEventList
{
    /**
     * A change to what the journal's pages show, which most live props follow.
     */
    public const array PAGE_CHANGES = [PageChanged::class];

    public const array RUN_OUTPUT = [RunOutputChanged::class];

    /**
     * The changes a window of agents' activity shows: the activity, what the pages show, and an inbox the viewer lost.
     */
    public const array AGENT_ACTIVITY = [
        AgentActivityChanged::class,
        PageChanged::class,
        InboxAccessEnded::class,
    ];

    /**
     * What a turn's thinking on an open page is read again on: the agents' activity, which ends a turn, and a batch of
     * the thinking itself.
     */
    public const array TURN_THINKING = [
        ...self::AGENT_ACTIVITY,
        PageData::TurnThinking,
    ];
}
