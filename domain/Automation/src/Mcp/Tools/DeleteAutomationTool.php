<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Mcp\AutomationCommandTool;
use Domain\Automation\Mcp\AutomationToolSchema;
use Domain\Automation\Models\Automation;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Removes an automation from the verified home.
 */
#[Name('automations_delete')]
#[RequiresSkill('automations')]
#[Policy(Automation::class, Authorize::Delete)]
#[Description('automation.mcp.tools.delete.description')]
final class DeleteAutomationTool extends AutomationCommandTool
{
    protected string $command = DeleteAutomationCommand::class;

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return AutomationToolSchema::versionedTarget($schema);
    }
}
