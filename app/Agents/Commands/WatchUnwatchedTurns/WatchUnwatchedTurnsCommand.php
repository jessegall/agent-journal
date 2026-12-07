<?php

declare(strict_types=1);

namespace App\Agents\Commands\WatchUnwatchedTurns;

use App\Agents\AgentCommand;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Enums\CommandEntry;

/**
 * The schedule watches again every running turn whose watch stopped, such as after a restart.
 *
 * @extends AgentCommand<null>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class WatchUnwatchedTurnsCommand extends AgentCommand {}
