<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolPolicies\Mcp;

use App\Mcp\CommandTool;
use Laravel\Mcp\Server\Attributes\Name;
use Tests\Fixtures\ToolPolicies\Commands\MoveSheetCommand;

#[Name('sheet_order_update')]
final class MoveSheetTool extends CommandTool
{
    protected string $command = MoveSheetCommand::class;
}
