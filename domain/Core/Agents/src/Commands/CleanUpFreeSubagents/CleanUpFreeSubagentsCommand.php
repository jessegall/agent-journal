<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\CleanUpFreeSubagents;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Core\Agents\Commands\AgentCommand;

/**
 * Cleans up after every subagent nobody needs any more now, without the wait the journal keeps itself.
 *
 * @extends AgentCommand<null>
 */
#[PageCommand(PageAccess::Owners)]
final readonly class CleanUpFreeSubagentsCommand extends AgentCommand {}
