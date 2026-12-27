<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Engine\Drivers\Attributes\SensitiveTool;
use App\Mcp\CommandTool;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Commands\CallIntegrationAction\CallIntegrationActionCommand;
use Domain\Integrations\Dto\ActionCallResult;
use Domain\Integrations\Resources\IntegrationChangeResource;
use Domain\Integrations\Support\InstallationAddress;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Calls an offered integration action or prepares the change for its owner.
 */
#[SensitiveTool]
#[Name(OfferedActionReader::TOOL)]
#[Description('integrations.mcp.tools.call_action.description')]
final class CallIntegrationActionTool extends CommandTool
{
    protected string $command = CallIntegrationActionCommand::class;

    public function __construct(private readonly InstallationAddress $address) {}

    /**
     * The name of the action and everything it takes, as one object.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'action' => $schema->string()
                ->description(__('integrations.mcp.tools.read_action.action.description'))
                ->required(),
            'arguments' => $schema->object()
                ->description(__('integrations.mcp.tools.call_action.arguments.description')),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        if (! $result instanceof ActionCallResult) {
            return parent::outputOf($result);
        }

        foreach ($result->refusal as $refusal) {
            throw $refusal;
        }

        foreach ($result->change as $change) {
            return $this->waitingFactsOf($change);
        }

        return [
            'external' => true,
            ...$result->output->get()->toArray(),
        ];
    }

    /**
     * Where the owner decides about the prepared change, and what the agent does while it waits.
     *
     * @param  IntegrationChangeResource  $change
     * @return array<string, string>
     */
    private function waitingFactsOf(IntegrationChangeResource $change): array
    {
        return [
            'change' => $change->id,
            'state' => $change->status->value,
            'link' => $this->address->route('integrations.changes.show', ['change' => $change->id]),
            'note' => self::waitingPrompt(),
        ];
    }

    /**
     * What the agent does while the change waits.
     */
    private static function waitingPrompt(): string
    {
        return __('integrations.prompts.change_prepared');
    }
}
