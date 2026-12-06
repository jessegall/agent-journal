<?php

declare(strict_types=1);

namespace App\Sessions\Commands\RecordUserHeartbeat;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Sessions\Policies\PresencePolicy;
use App\Sessions\SessionCommand;

/**
 * Records a heartbeat of the calling user at the database server's time; the user comes from the current actor.
 *
 * @extends SessionCommand<null>
 */
#[Authorize(PresencePolicy::class, AccessType::Edit)]
final readonly class RecordUserHeartbeatCommand extends SessionCommand {}
