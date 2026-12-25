<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolPolicies\Mcp;

use App\Mcp\CommandTool;
use Laravel\Mcp\Server\Attributes\Name;
use Tests\Fixtures\ToolPolicies\Commands\MoveShelfCommand;

#[Name('move_shelf')]
final class MoveShelfTool extends CommandTool
{
    protected string $command = MoveShelfCommand::class;
}
