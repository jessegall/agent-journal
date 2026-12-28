<?php

declare(strict_types=1);

namespace Domain\Delegation\Mcp\Tools;

use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\StartsAgent;
use App\Mcp\Attributes\UseWords;
use App\Mcp\JournalTool;
use App\Mcp\ToolCommandInput;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Support\AgentJobSchema;
use Domain\Delegation\Support\BulkAgentStarter;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Starts a child agent for each of several jobs, each by a command of its own, so one refusal undoes none of the others.
 */
#[StartsAgent]
#[RequiresSkill('subagents')]
#[Name('agents_dispatch_many')]
#[UseWords('delegation.mcp.tools.dispatch_many.done')]
#[Description('delegation.mcp.tools.dispatch_many.description')]
final class DispatchManyAgentsTool extends JournalTool
{
    public function __construct(
        private readonly AgentJobSchema $jobs,
        private readonly RecordTypeRegistry $types,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $profile = $schema->string()->description(__('delegation.mcp.tools.dispatch_many.profile'));
        $place = $this->jobs->ofPlace($schema);

        $job = $schema->object([
            ...$this->jobs->ofJob($schema),
            'profile' => $profile,
            ...$place,
        ]);

        return [
            'jobs' => $schema->array()
                ->items($job)
                ->min(1)
                ->max(BulkAgentStarter::JOBS_LIMIT)
                ->description(__('delegation.mcp.tools.dispatch_many.jobs'))
                ->required(),
            'profile' => $profile,
            ...$place,
        ];
    }

    /**
     * Starts the agents, and says which started and which did not; or why none did.
     */
    public function handle(Request $request, BulkAgentStarter $starter): Response
    {
        $jobs = array_values(array_filter(Arr::wrap($request->get('jobs')), is_array(...)));
        $shared = Arr::except($request->all(), 'jobs');

        try {
            $outcome = $starter->startAll($jobs, $shared, $this->commandOf(...));
        } catch (DomainRefusal $refusal) {
            return Response::error($refusal->messageForAgent());
        }

        return Response::json($outcome);
    }

    /**
     * The single dispatch command for a job, including any shared arguments it uses.
     *
     * @param  array<string, mixed>  $arguments
     * @return DispatchAgentCommand
     */
    private function commandOf(array $arguments): DispatchAgentCommand
    {
        $request = new Request($arguments);
        $input = new ToolCommandInput($request, $this->types);

        return new CommandBuilder()->build(DispatchAgentCommand::class, $input);
    }
}
