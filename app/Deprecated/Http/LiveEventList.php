<?php

declare(strict_types=1);

namespace App\Deprecated\Http;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Events\AgentActivityChanged;
use App\Deprecated\Http\Events\InboxAccessEnded;
use App\Deprecated\Http\Events\RunOutputChanged;

/**
 * The events a page property typed LiveProp is read again on, named in its Resolver attribute's `live`.
 *
 * @deprecated
 */
final readonly class LiveEventList
{
    public const array RUN_OUTPUT = [RunOutputChanged::class];

    /**
     * The event name a client listens to for the agents' activity, for a list that follows it.
     */
    public const string AGENT_ACTIVITY_NAME = AgentActivityChanged::NAME;

    /**
     * The changes a window of agents' activity shows: the activity, its inbox and dock, and an inbox the viewer lost.
     */
    public const array AGENT_ACTIVITY = [
        AgentActivityChanged::class,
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
