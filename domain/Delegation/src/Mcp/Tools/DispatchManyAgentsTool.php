<?php

declare(strict_types=1);

namespace Domain\Delegation\Mcp\Tools;

use App\Engine\Bus\CommandBuilder;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Mcp\Attributes\MostQueries;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\StartsAgent;
use App\Mcp\Attributes\UseWords;
use App\Mcp\Contracts\AddsRemark;
use App\Mcp\Contracts\KeepsAnswer;
use App\Mcp\JournalTool;
use App\Mcp\ToolCommandInput;
use Domain\Delegation\Commands\DispatchAgent\DispatchAgentCommand;
use Domain\Delegation\Support\AgentJobSchema;
use Domain\Delegation\Support\BulkAgentStarter;
use Domain\Delegation\Support\DispatchQuestionService;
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
#[Name(self::NAME)]
#[UseWords('delegation.mcp.tools.dispatch_many.done')]
#[Description('delegation.mcp.tools.dispatch_many.description')]
#[MostQueries(146, 'it starts several agents, each with an inbox, a run and a wait, and says who waits for a place', alike: 8)]
final class DispatchManyAgentsTool extends JournalTool implements AddsRemark, KeepsAnswer
{
    public const string NAME = 'agents_dispatch_many';

    /**
     * The commands of the jobs that name a task, built once.
     *
     * @var list<list<DispatchAgentCommand>>
     */
    private array $built = [];

    public function __construct(
        private readonly AgentJobSchema $jobs,
        private readonly RecordTypeRegistry $types,
        private readonly DispatchQuestionService $asking,
        private readonly BulkAgentStarter $starter,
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
    public function handle(Request $request): Response
    {
        try {
            $outcome = $this->starter->startAll(
                self::jobsIn($request),
                self::sharedIn($request),
                $this->commandOf(...),
            );
        } catch (DomainRefusal $refusal) {
            return Response::error($refusal->messageForAgent());
        }

        return Response::json($outcome);
    }

    /**
     * The command of each job that names a task and can be built; one that cannot is left to the start, which says why.
     *
     * @param  Request  $request
     * @return list<DispatchAgentCommand>
     */
    private function commandsIn(Request $request): array
    {
        return $this->built[0] ??= $this->builtFrom($request);
    }

    /**
     * Builds the commands of the jobs that name a task.
     *
     * @param  Request  $request
     * @return list<DispatchAgentCommand>
     */
    private function builtFrom(Request $request): array
    {
        $shared = self::sharedIn($request);
        $jobs = array_map(static fn (array $job): array => [...$shared, ...$job], self::jobsIn($request));
        $tasked = array_values(array_filter($jobs, static fn (array $job): bool => isset($job['task'])));

        return $this->starter->commandsOf($tasked, $this->commandOf(...));
    }

    /**
     * The jobs of the call.
     *
     * @param  Request  $request
     * @return list<array<string, mixed>>
     */
    private static function jobsIn(Request $request): array
    {
        return array_values(array_filter($request->array('jobs'), is_array(...)));
    }

    /**
     * The arguments every job has that does not give its own.
     *
     * @param  Request  $request
     * @return array<string, mixed>
     */
    private static function sharedIn(Request $request): array
    {
        return Arr::except($request->all(), 'jobs');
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
