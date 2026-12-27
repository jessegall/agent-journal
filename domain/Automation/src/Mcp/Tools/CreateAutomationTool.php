<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Mcp\AutomationToolAccess;
use Domain\Automation\Mcp\AutomationToolSchema;
use Domain\Automation\Models\Automation;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Creates an automation in the verified home.
 */
#[Name(self::NAME)]
#[RequiresSkill('automations')]
#[Policy(Automation::class, Authorize::Create)]
#[Description('automation.mcp.tools.create.description')]
final class CreateAutomationTool extends CommandTool
{
    public const string NAME = 'automations_create';

    protected string $command = CreateAutomationCommand::class;

    public function __construct(
        private readonly AutomationToolAccess $access,
        private readonly AutomationToolSchema $fields,
    ) {}

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->fields->definition($schema),
            'chat' => AutomationToolSchema::chat($schema),
            'place' => $schema->string()->description(__('automation.mcp.create_place')),
            'requestKey' => $schema->string()
                ->max(CreateAutomationData::REQUEST_KEY_LIMIT)
                ->description(__('automation.mcp.request_key'))
                ->required(),
        ];
    }

    #[Override]
    protected function commandFor(Request $request): Command
    {
        AutomationToolSchema::assertArguments($request, $this->schema(...));

        $data = CreateAutomationData::validateAndCreate($this->access->definitionInHome($request->all()));

        return new CreateAutomationCommand($data);
    }

    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        return $this->access->safeResult($result);
    }
}
