<?php

declare(strict_types=1);

namespace App\Engine\Health\Commands\RecordAgentActivity;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;

/**
 * Writes the command starts counted since the last time to the rows of their agents.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class RecordAgentActivityCommand extends Command {}
