<?php

declare(strict_types=1);

namespace App\Sessions\Commands\RecordUserHeartbeat;

use App\Access\Policies\UserAccountPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Sessions\SessionCommand;

/**
 * Records a heartbeat of the calling user at the database server's time; the user comes from the current actor.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(RecordUserHeartbeatHandler::class)]
#[Authorize(UserAccountPolicy::class, AccessType::RecordPresence)]
final readonly class RecordUserHeartbeatCommand extends SessionCommand {}
