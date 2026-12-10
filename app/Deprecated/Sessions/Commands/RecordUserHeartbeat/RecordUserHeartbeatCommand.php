<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\RecordUserHeartbeat;

use App\Deprecated\Sessions\SessionCommand;

/**
 * Records a heartbeat of the calling user at the database server's time; the user comes from the current actor.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
final readonly class RecordUserHeartbeatCommand extends SessionCommand {}
