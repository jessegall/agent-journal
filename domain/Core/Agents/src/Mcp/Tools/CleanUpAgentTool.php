<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Engine\Drivers\CleanUp\AgentCleaner;
use App\Engine\Drivers\CleanUp\Contracts\AwaitsLook;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Core\Agents\Commands\CleanUpAgent\CleanUpAgentCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('agents_clean_up')]
#[Policy(Agent::class, Authorize::Update)]
#[UseWords('agents.mcp.tools.clean_up.done')]
#[Description('agents.mcp.tools.clean_up.description')]
final class CleanUpAgentTool extends CommandTool
{
    protected string $command = CleanUpAgentCommand::class;

    /**
     * The ids of the processes the agent ran as this call began.
     *
     * @var list<string>
     */
    private array $running = [];

    public function __construct(
        private readonly ProcessReader $processes,
        private readonly AgentCleaner $cleaner,
    ) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'agent' => $schema->string()->description(__('agents.mcp.tools.clean_up.agent.description'))->required(),
            'lostFiles' => $schema->array()
                ->items($schema->string())
                ->description(__('agents.mcp.tools.clean_up.lost_files.description')),
        ];
    }

    /**
     * The clean-up, noting what the agent runs before it.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $command = parent::commandFor($request);
        $agent = Agent::query()->findOrFail($request->string('agent')->toString());

        $this->running = array_column($this->processes->runningInBackgroundOf($agent->actor_id), 'id');

        return $command;
    }

    /**
     * The agent that was cleaned up, or, when it still ran something, a line for each process that was stopped. One
     * whose copy is looked at first gives that.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        foreach ($this->waitTextOf($result) as $text) {
            return $text;
        }

        if ($this->running === []) {
            return parent::outputOf($result);
        }

        $lines = array_map(StopAgentProcessesTool::lineOf(...), $this->processes->endsOf($this->running));

        return implode("\n", [__('agents.mcp.tools.clean_up.stopped'), ...$lines]);
    }

    /**
     * The text of the wait for the agent's copy; none once it was cleaned up.
     *
     * @param  AgentResource  $agent
     * @return Option<string>
     */
    private function waitTextOf(AgentResource $agent): Option
    {
        return $this->cleaner->awaitedCopyOf($agent->actorId)
            ->filter(static fn (AwaitsLook $copy): bool => $copy->isAskedFor())
            ->map(static fn (AwaitsLook $copy): string => $copy->waitText());
    }
}
