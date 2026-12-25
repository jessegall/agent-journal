<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolPolicies\Mcp;

use App\Mcp\CommandTool;
use Laravel\Mcp\Server\Attributes\Name;
use Tests\Fixtures\ToolPolicies\Commands\MoveFolderCommand;

#[Name('move_folder')]
final class MoveFolderTool extends CommandTool
{
    protected string $command = MoveFolderCommand::class;
}
