<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\MarkContextStart;

use App\Actors\ActorReference;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Command;
use App\Drivers\Hooks\Enums\ContextStartType;

/**
 * An agent's context started: a session start, resume, clear or compaction shows as a mark in each chat it takes part
 * in. Only the chat's context start listener runs it.
 *
 * @extends Command<null>
 */
#[ReadsOneSnapshot]
final readonly class MarkContextStartCommand extends Command
{
    public function __construct(public ActorReference $agent, public ContextStartType $type) {}
}
