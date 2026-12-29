<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\Attributes\UseWords;
use App\Mcp\Contracts\Confirmable;
use App\Mcp\JournalTool;
use Domain\Core\Agents\Data\DeleteAgentWorkData;
use Domain\Core\Agents\Support\AgentWorkRemover;
use Illuminate\Container\Container;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Deletes what child agents made at their work, each record by a command of its own, once the caller answered how many
 * there are.
 */
#[Name('agents_delete_work')]
#[UseWords('agents.mcp.tools.delete_work.done')]
#[Description('agents.mcp.tools.delete_work.description')]
final class DeleteAgentWorkTool extends JournalTool implements Confirmable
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
        ];
    }

    /**
     * How many records of each kind would go; none when there is nothing to delete.
     *
     * @param  Request  $request
     * @return Option<string>
     */
    #[Override]
    public function questionFor(Request $request): Option
    {
        $remover = Container::getInstance()->make(AgentWorkRemover::class);
        $counts = $remover->countsOf(DeleteAgentWorkData::from($request));

        if ($counts === []) {
            return new None();
        }

        $listed = [];

        foreach ($counts as $type => $count) {
            $listed[] = "{$type}: {$count}";
        }

        return new Some(__('agents.mcp.tools.delete_work.question', ['records' => implode(', ', $listed)]));
    }

    /**
     * Deletes, and says how many of each kind there were and what stays; or why nothing was done.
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
