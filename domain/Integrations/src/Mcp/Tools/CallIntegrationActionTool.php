<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Mcp\Attributes\SensitiveTool;
use App\Mcp\JournalTool;
use Domain\Integrations\Actions\IntegrationActionCaller;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Exceptions\IntegrationChangeRefused;
use Domain\Profiles\ProfilesDomain;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[SensitiveTool]
#[Name(OfferedActionReader::TOOL)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
#[Description('integrations.mcp.tools.call_action.description')]
final class CallIntegrationActionTool extends JournalTool
{
    /**
     * The answer of the service, or the change that now waits for its owner.
     */
    public function handle(Request $request, CurrentActor $current, IntegrationActionCaller $actions): Response
    {
        $reference = $request->string('action')->toString();
        $arguments = $request->collect('arguments')->all();

        try {
            $outcome = $actions->call($current->actor(), $reference, $arguments);
        } catch (ActionRefused|IntegrationChangeRefused $refused) {
            return Response::error($refused->getMessage());
        }

        return Response::json($outcome);
    }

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
}
