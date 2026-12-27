<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Attributes\SensitiveTool;
use App\Mcp\JournalTool;
use Domain\Integrations\Models\IntegrationChange;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[SensitiveTool]
#[Name('integration_changes_read')]
#[Policy(IntegrationChange::class, Authorize::Read)]
#[Description('integrations.mcp.tools.read_change.description')]
final class ReadIntegrationChangeTool extends JournalTool
{
    /**
     * How far a change of the agent is, with the answer once it was sent; a change of another agent is not found.
     */
    public function handle(Request $request, CurrentActor $current): Response
    {
        $change = IntegrationChange::query()
            ->forActorId($current->actor()->actorId())
            ->whereKey($request->string('change')->toString())
            ->option()
            ->filter($this->allows(...));

        return $change->map(self::stateOf(...))->getOrCall(
            static fn (): Response => Response::error(__('integrations.change_refused.missing')),
        );
    }

    /**
     * How far the change is, as the agent reads it.
     */
    private static function stateOf(IntegrationChange $change): Response
    {
        $output = $change->output->map(static fn (string $text): array => ['output' => $text]);

        return Response::json([
            'external' => true,
            'change' => $change->id,
            'title' => $change->title,
            'state' => $change->currentStatus()->value,
            ...$output->getOrElse([]),
        ]);
    }

    /**
     * The id of the change.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'change' => $schema->string()
                ->description(__('integrations.mcp.tools.read_change.change.description'))
                ->required(),
        ];
    }
}
