<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\RequiresSkill;
use Domain\Automation\Commands\UpdateAutomation\UpdateAutomationCommand;
use Domain\Automation\Mcp\AutomationCommandTool;
use Domain\Automation\Mcp\AutomationToolAccess;
use Domain\Automation\Mcp\AutomationToolSchema;
use Domain\Automation\Models\Automation;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Changes the definition of an automation in the verified home.
 */
#[Name(self::NAME)]
#[RequiresSkill('automations')]
#[Policy(Automation::class, Authorize::Update)]
#[Description('automation.mcp.tools.update.description')]
final class UpdateAutomationTool extends AutomationCommandTool
{
    public const string NAME = 'automations_update';

    protected string $command = UpdateAutomationCommand::class;

    public function __construct(AutomationToolAccess $access, private readonly AutomationToolSchema $fields)
    {
        parent::__construct($access);
    }

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [...AutomationToolSchema::versionedTarget($schema), ...$this->fields->definition($schema)];
    }
}
