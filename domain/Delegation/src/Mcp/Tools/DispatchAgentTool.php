<?php

declare(strict_types=1);

namespace Domain\Delegation\Mcp\Tools;

use App\Engine\Options\Option;
use App\Mcp\Attributes\MostQueries;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\StartsAgent;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use App\Mcp\Contracts\AddsRemark;
use App\Mcp\Contracts\KeepsAnswer;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Support\AgentJobSchema;
use Domain\Delegation\Support\DispatchQuestionService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[StartsAgent]
#[Name(self::NAME)]
#[RequiresSkill('subagents')]
#[UseWords('delegation.mcp.tools.dispatch.done')]
#[Description('delegation.mcp.tools.dispatch.description')]
#[MostQueries(81, 'it makes an agent, its inbox, its copy, its first run and its wait, and says when it waits for a place', alike: 5)]
final class DispatchAgentTool extends CommandTool implements AddsRemark, KeepsAnswer
{
    public const string NAME = 'agents_dispatch';

    protected string $command = DispatchAgentCommand::class;

    /**
     * The command of a call that names a task, built once.
     *
     * @var list<list<DispatchAgentCommand>>
     */
    private array $built = [];

    public function __construct(
        private readonly AgentJobSchema $jobs,
        private readonly DispatchQuestionService $asking,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function questionFor(Request $request): Option
    {
        return $this->asking->questionFor($this->commandsIn($request));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function remarkFor(Request $request): Option
    {
        return $this->asking->remarkFor($this->commandsIn($request));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keepAnswer(Request $request, string $answer): void
    {
        $this->asking->keepAnswer($this->commandsIn($request), $answer);
    }

    /**
     * The command the call runs, in a list; none for a call that names no task, about which nothing is asked.
     *
     * @param  Request  $request
     * @return list<DispatchAgentCommand>
     */
    private function commandsIn(Request $request): array
    {
        if ($request->string('task')->trim()->isEmpty()) {
            return [];
        }

        $command = $this->commandFor($request);

        return $this->built[0] ??= $command instanceof DispatchAgentCommand ? [$command] : [];
    }

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'profile' => $schema->string()->description(__('delegation.mcp.tools.dispatch.profile'))->required(),
            ...$this->jobs->ofJob($schema),
            ...$this->jobs->ofPlace($schema),
        ];
    }
}
