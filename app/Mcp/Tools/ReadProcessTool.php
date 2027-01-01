<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Shell\Commands\ShowProcessEnd\ShowProcessEndCommand;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Models\Process;
use App\Engine\States\Commands\KeepGivenText\KeepGivenTextCommand;
use App\Engine\States\GivenTextReader;
use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\Attributes\UseWords;
use App\Mcp\FailureLines;
use App\Mcp\JournalTool;
use App\Mcp\UnreadOutput;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[AlwaysLoaded]
#[Name('processes_read')]
#[Policy(Process::class, Authorize::Read)]
#[UseWords('core.mcp.tools.read_process.done')]
#[Description('core.mcp.tools.read_process.description')]
final class ReadProcessTool extends JournalTool
{
    private const int DEFAULT_LINES = 60;

    private const int FAILED_TEST_LINES = 20;

    private const int LINES_LIMIT = 2000;

    public function __construct(
        private readonly GivenTextReader $given,
        private readonly CurrentActor $current,
        private readonly CommandBus $commands,
    ) {}

    /**
     * Gives the process with the lines of its output the agent does not have, or says that it is gone.
     */
    public function handle(Request $request, ProcessReader $processes): Response
    {
        $process = Process::query()->withReference($request->string('process')->toString())->withOutputEnd()->option()
            ->filter($this->allows(...));

        foreach ($process as $found) {
            $answer = $this->answerOf($request, $processes->observationOf($found, self::LINES_LIMIT));

            if (! $found->status->isPending()) {
                $this->commands->dispatch(new ShowProcessEndCommand($this->current->actor()->actorId(), $found->id));
            }

            return Response::json($answer);
        }

        return Response::error(RecordMissing::of(Process::class)->getMessage());
    }

    /**
     * How far the process is and the output new to the agent: a note first on what it had, and of a failed test run the
     * failures before the last lines.
     *
     * @param  Request  $request
     * @param  ProcessObservation  $seen
     * @return array<string, mixed>
     */
    private function answerOf(Request $request, ProcessObservation $seen): array
    {
        $details = $seen->detailsAt(now());
        $actor = $this->current->actor();
        $key = "process:{$seen->process->id}";
        $mark = $this->givenMark($request, $actor, $key);
        $unread = UnreadOutput::of((string) ($details['output'] ?? null), $mark);
        $failures = $this->failuresIn($seen, $unread);
        $limit = $this->linesAsked($request, $failures);
        $shown = array_slice($unread->lines, -$limit);

        if ($unread->lines !== []) {
            $mark = $unread->markAfter(count($shown));

            $this->commands->dispatch(new KeepGivenTextCommand($actor->actorId(), $key, $mark));
        }

        unset($details['output']);

        return array_filter([
            'note' => $this->noteOn($request, $unread, $shown)->getOrElse(null),
            ...$details,
            'failures' => implode("\n", $failures),
            'output' => implode("\n", $shown),
        ], static fn (mixed $value): bool => Option::fromValue($value)->isDefined());
    }

    /**
     * The failure lines of a test run that ended badly, among the lines new to the agent; none for any other.
     *
     * @param  ProcessObservation  $seen
     * @param  UnreadOutput  $unread
     * @return list<string>
     */
    private function failuresIn(ProcessObservation $seen, UnreadOutput $unread): array
    {
        $process = $seen->process;
        $code = $process->exitCode->getOrElse(0);

        $isShort = count($unread->lines) <= self::FAILED_TEST_LINES;

        if ($isShort || $code === 0 || $process->type !== ProcessType::Test) {
            return [];
        }

        return FailureLines::in($unread->lines);
    }

    /**
     * How many of the last lines to give: those asked, else fewer where the failures stand apart.
     *
     * @param  Request  $request
     * @param  list<string>  $failures
     * @return int
     */
    private function linesAsked(Request $request, array $failures): int
    {
        $usual = $request->boolean('all') ? self::LINES_LIMIT : self::DEFAULT_LINES;
        $fallback = $failures === [] ? $usual : self::FAILED_TEST_LINES;

        return max(1, min($request->integer('lines', $fallback), self::LINES_LIMIT));
    }

    /**
     * What the agent has to know about the lines it gets: how many it had, and that there are no more than these.
     *
     * @param  Request  $request
     * @param  UnreadOutput  $unread
     * @param  list<string>  $shown
     * @return Option<string>
     */
    private function noteOn(Request $request, UnreadOutput $unread, array $shown): Option
    {
        $new = count($unread->lines);

        foreach ($unread->hadCount as $had) {
            return new Some(match (true) {
                $new === 0 => __('core.mcp.tools.read_process.note.nothing_new', ['had' => $had]),
                $new > count($shown) => __('core.mcp.tools.read_process.note.some_new', [
                    'had' => $had,
                    'new' => $new,
                    'shown' => count($shown),
                ]),
                default => __('core.mcp.tools.read_process.note.new', [
                    'had' => $had,
                    'new' => $new,
                ]),
            });
        }

        return Option::when(
            $request->integer('lines') > $new,
            static fn (): string => __('core.mcp.tools.read_process.note.all_there_is', ['count' => $new]),
        );
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'process' => $schema->anyOf([$schema->integer()->min(1), $schema->string()])
                ->description(__('core.mcp.tools.read_process.process.description'))
                ->required(),
            'lines' => $schema->integer()->description(__('core.mcp.tools.read_process.lines.description')),
            'all' => $schema->boolean()->description(__('core.mcp.tools.read_process.all.description')),
        ];
    }

    /**
     * Where the agent read up to, unless all is asked for.
     *
     * @param  Request  $request
     * @param  Actor  $actor
     * @param  string  $key
     * @return Option<string>
     */
    private function givenMark(Request $request, Actor $actor, string $key): Option
    {
        if ($request->boolean('all')) {
            return new None();
        }

        return $this->given->markOf($actor, $key);
    }
}
