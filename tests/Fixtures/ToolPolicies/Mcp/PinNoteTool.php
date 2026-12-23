<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolPolicies\Mcp;

use App\Mcp\CommandTool;
use Laravel\Mcp\Server\Attributes\Name;
use Tests\Fixtures\ToolPolicies\Commands\PinNoteCommand;

#[Name('pins_create')]
final class PinNoteTool extends CommandTool
{
    protected string $command = PinNoteCommand::class;
}
