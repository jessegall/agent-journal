<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolPolicies\Mcp;

use App\Mcp\CommandTool;
use Laravel\Mcp\Server\Attributes\Name;
use Tests\Fixtures\ToolPolicies\Commands\CreateSheetCommand;

#[Name('sheets_create')]
final class CreateSheetTool extends CommandTool
{
    protected string $command = CreateSheetCommand::class;
}
