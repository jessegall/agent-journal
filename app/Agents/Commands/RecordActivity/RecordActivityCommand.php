<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordActivity;

use App\Actors\ActorReference;
use App\Agents\AgentCommand;
use App\Agents\Enums\ActivityType;
use App\Bus\Attributes\HandledBy;

/**
 * Writes what an actor did as an entry of its activity; only a narration and an agent's post to a user's inbox run it.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(RecordActivityHandler::class)]
final readonly class RecordActivityCommand extends AgentCommand
{
    public function __construct(public ActorReference $agent, public ActivityType $type, public string $subject) {}
}
