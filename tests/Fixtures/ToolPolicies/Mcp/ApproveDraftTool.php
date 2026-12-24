<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolPolicies\Mcp;

use App\Mcp\CommandTool;
use Laravel\Mcp\Server\Attributes\Name;
use Tests\Fixtures\ToolPolicies\Commands\ApproveDraftCommand;

#[Name('drafts_approve')]
final class ApproveDraftTool extends CommandTool
{
    protected string $command = ApproveDraftCommand::class;
}
