<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolCommands;

use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\CommandTool;
use Domain\Notes\Commands\DeleteNote\DeleteNoteCommand;

#[ToolUse(ToolType::Write)]
final class SendNoteTool extends CommandTool
{
    protected string $command = DeleteNoteCommand::class;
}
