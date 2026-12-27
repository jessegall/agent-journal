<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolCommands;

use App\Engine\Bus\CommandBus;
use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\JournalTool;
use Domain\Projects\Commands\StopFolderWork\StopFolderWorkCommand;

#[ToolUse(ToolType::Read)]
final class FollowNoteTool extends JournalTool
{
    public function handle(CommandBus $commands): void
    {
        $commands->dispatch(new StopFolderWorkCommand('note'));
    }
}
