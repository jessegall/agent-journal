<?php

declare(strict_types=1);

namespace Tests\Fixtures\UnlistedState;

use App\Engine\States\ActorState;
use App\Engine\States\Attributes\State;
use Domain\Core\Agents\AgentActorType;

#[State(AgentActorType::class, 'parcels.left_out')]
final class LeftOutState extends ActorState {}
