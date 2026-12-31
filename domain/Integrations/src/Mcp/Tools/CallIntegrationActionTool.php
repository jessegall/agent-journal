<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Attributes\SensitiveTool;
use App\Mcp\JournalTool;
use App\Mcp\ToolRefusalReporter;
use Domain\Integrations\Actions\ActionCaller;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Data\CallIntegrationActionData;
use Domain\Integrations\Data\WaitingChangeData;
use Domain\Integrations\Dto\ActionCallResult;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Resources\IntegrationChangeResource;
use Domain\Integrations\Support\InstallationAddress;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Support\ValidationMessages;
use Override;

/**
 * Calls an offered integration action or prepares the change for its owner.
 */
#[SensitiveTool]
#[Name(OfferedActionReader::TOOL)]
#[Description('integrations.mcp.tools.call_action.description')]
final class CallIntegrationActionTool extends JournalTool
{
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
     * What the service answered, or where its owner decides about the change; a refusal says why.
     */
    public function handle(
        Request $request,
        ActionCaller $actions,
        CurrentActor $actor,
        ToolRefusalReporter $refusals,
    ): Response {
        try {
            $data = CallIntegrationActionData::validateAndCreate($request->all());

            return self::textResponseOf($this->outputOf($actions->call($data, $actor->actor())));
        } catch (DomainRefusal $refusal) {
            $refusals->report($this, $refusal->getMessage());

            return Response::error($refusal->messageForAgent());
        } catch (ValidationException $failure) {
            $reason = ValidationMessages::from($failure);

            $refusals->report($this, $reason);

            return Response::error($reason);
        }
    }

    /**
     * What the agent reads of the result.
     *
     * @param  ActionCallResult  $result
     * @return array<string, mixed>|WaitingChangeData
     *
     * @throws ActionRefused
     */
    private function outputOf(ActionCallResult $result): array|WaitingChangeData
    {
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
     * @return WaitingChangeData
     */
    private function waitingFactsOf(IntegrationChangeResource $change): WaitingChangeData
    {
        return WaitingChangeData::from([
            'change' => $change->id,
            'state' => $change->status->value,
            'link' => $this->address->route('integrations.changes.show', ['change' => $change->id]),
            'note' => self::waitingPrompt(),
        ]);
    }

    /**
     * What the agent does while the change waits.
     */
    private static function waitingPrompt(): string
    {
        return __('integrations.prompts.change_prepared');
    }
}
