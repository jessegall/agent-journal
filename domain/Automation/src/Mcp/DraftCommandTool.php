<?php

declare(strict_types=1);

namespace Domain\Automation\Mcp;

use App\Engine\Bus\Command;
use App\Engine\Options\Option;
use App\Mcp\CommandTool;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Resources\AutomationDraftResource;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Override;

/**
 * A tool that works on one draft in the chat of the agent, or in another chat of its user, and says what is left of it.
 */
abstract class DraftCommandTool extends CommandTool
{
    public function __construct(
        private readonly AutomationToolAccess $access,
        protected readonly DraftToolSchema $fields,
    ) {}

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

    /**
     * The command on the draft, once the draft stands in the chat the tool works in.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $home = $this->access->home(Option::fromValue($request->string('chat')->toString()));
        $draft = AutomationDraft::query()->findOrFail($request->string('draft')->toString());

        if (! $draft->homeReference()->equals($home)) {
            throw AutomationRefused::outsideHome();
        }

        return $this->commandOn($draft, $request);
    }

    /**
     * What the tool does with the draft.
     */
    abstract protected function commandOn(AutomationDraft $draft, Request $request): Command;

    /**
     * The draft and its chat, as every tool on a draft names them.
     *
     * @param  JsonSchema  $schema
     * @return array<string, mixed>
     */
    final protected static function target(JsonSchema $schema): array
    {
        return [
            'draft' => $schema->string()->description(__('automation.mcp.draft'))->required(),
            'chat' => AutomationToolFields::chat($schema),
        ];
    }

    /**
     * The draft with the version the agent read, for a tool that has it run.
     *
     * @param  JsonSchema  $schema
     * @return array<string, mixed>
     */
    final protected static function versionedTarget(JsonSchema $schema): array
    {
        return [
            ...self::target($schema),
            'version' => $schema->integer()->min(1)->description(__('automation.mcp.version'))->required(),
        ];
    }
}
