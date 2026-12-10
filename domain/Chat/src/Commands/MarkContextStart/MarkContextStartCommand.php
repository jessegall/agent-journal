<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\MarkContextStart;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Attributes\NeedsOneSnapshot;
use App\Deprecated\Drivers\Hooks\Enums\ContextStartType;
use Domain\Chat\ChatCommand;

/**
 * An agent's context started: a session start, resume, clear or compaction shows as a mark in each chat it takes part
 * in. Only the chat's context start listener runs it.
 *
 * @extends ChatCommand<null>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
final readonly class MarkContextStartCommand extends ChatCommand
{
    public function __construct(public ActorReference $agent, public ContextStartType $type) {}
}
