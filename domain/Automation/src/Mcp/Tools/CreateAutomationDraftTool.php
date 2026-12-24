<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Engine\Options\Option;
use App\Mcp\CommandTool;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Data\CreateAutomationDraftData;
use Domain\Automation\Mcp\AutomationToolAccess;
use Domain\Automation\Mcp\AutomationToolFields;
use Domain\Automation\Mcp\DraftToolSchema;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Resources\AutomationDraftResource;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Starts a draft in the chat of the agent, or in another chat of its user.
 */
#[Name('automation_drafts_create')]
#[Policy(AutomationDraft::class, Authorize::Create)]
#[Description('automation.mcp.tools.draft_create.description')]
final class CreateAutomationDraftTool extends CommandTool
{
    protected string $command = CreateAutomationDraftCommand::class;

    public function __construct(
        private readonly AutomationToolAccess $access,
        private readonly DraftToolSchema $fields,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->fields->schema($schema),
            'chat' => AutomationToolFields::chat($schema),
            'requestKey' => $schema->string()->max(100)->description(__('automation.mcp.request_key'))->required(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $home = $this->access->home(Option::fromValue($request->string('chat')->toString()));

        $data = CreateAutomationDraftData::validateAndCreate([
            'place' => $home->toText(),
            'fields' => array_intersect_key($request->all(), array_flip(DraftToolSchema::NAMES)),
            'requestKey' => $request->string('requestKey')->toString(),
        ]);

        return new CreateAutomationDraftCommand($data);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        if ($result instanceof AutomationDraftResource) {
            return $this->fields->receiptOf($result);
        }

        return parent::outputOf($result);
    }
}
