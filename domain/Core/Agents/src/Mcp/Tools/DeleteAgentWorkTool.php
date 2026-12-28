<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Mcp\Attributes\UseWords;
use App\Mcp\JournalTool;
use Domain\Core\Agents\Data\DeleteAgentWorkData;
use Domain\Core\Agents\Support\AgentWorkRemover;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Counts what child agents made at their work and deletes it once the caller confirms, each record by a command of its own.
 */
#[Name('agents_delete_work')]
#[UseWords('agents.mcp.tools.delete_work.done')]
#[Description('agents.mcp.tools.delete_work.description')]
final class DeleteAgentWorkTool extends JournalTool
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'agents' => $schema->array()
                ->items($schema->string())
                ->min(1)
                ->max(AgentWorkRemover::AGENTS_LIMIT)
                ->description(__('agents.mcp.tools.delete_work.agents.description'))
                ->required(),
            'isConfirmed' => $schema->boolean()
                ->description(__('agents.mcp.tools.delete_work.confirmed.description')),
        ];
    }

    /**
     * Counts or deletes, and says how many of each kind there were and what stays; or why nothing was done.
     */
    public function handle(Request $request, AgentWorkRemover $remover): Response
    {
        try {
            $outcome = $remover->handle(DeleteAgentWorkData::from($request));
        } catch (DomainRefusal $refusal) {
            return Response::error($refusal->messageForAgent());
        }

        return Response::json($outcome);
    }
}
