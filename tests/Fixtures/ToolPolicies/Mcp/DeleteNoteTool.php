<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolPolicies\Mcp;

use App\Mcp\CommandTool;
use Laravel\Mcp\Server\Attributes\Name;
use Tests\Fixtures\ToolPolicies\Commands\DeleteNoteCommand;

#[Name('notes_delete')]
final class DeleteNoteTool extends CommandTool
{
    protected string $command = DeleteNoteCommand::class;
}
