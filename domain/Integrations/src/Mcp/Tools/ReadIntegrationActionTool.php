<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Mcp\JournalTool;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Profiles\ProfilesDomain;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('integration_actions_read')]
#[RequiresOptionalDomain(ProfilesDomain::class)]
#[Description('integrations.mcp.tools.read_action.description')]
final class ReadIntegrationActionTool extends JournalTool
{
    /**
     * One action with the JSON schema of what it takes.
     */
    public function handle(Request $request, CurrentActor $current, OfferedActionReader $offers): Response
    {
        try {
            $offer = $offers->get($current->actor()->actorId(), $request->string('action')->toString());
        } catch (ActionRefused $refused) {
            return Response::error($refused->getMessage());
        }

        return Response::json([
            'external' => true,
            ...$offer->facts(),
            'input' => $offer->action->inputSchema(),
        ]);
    }

    /**
     * The name of the action.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'action' => $schema->string()
                ->description(__('integrations.mcp.tools.read_action.action.description'))
                ->required(),
        ];
    }
}
