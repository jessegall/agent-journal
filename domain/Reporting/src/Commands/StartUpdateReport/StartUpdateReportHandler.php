<?php

declare(strict_types=1);

namespace Domain\Reporting\Commands\StartUpdateReport;

use App\Actors\ActorReference;
use App\Actors\Contracts\AgentTextRenderer;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Dtos\AgentText;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use Domain\Reporting\Commands\Support\ReportingCommandHandler;
use Domain\Reporting\Models\ReporterRun;
use Domain\Reporting\Support\ReporterStart;
use Domain\Reporting\Support\ReporterWindow;
use Generator;

#[AtomicChildren('The reporter starts with its run and its job, or not at all.')]
final readonly class StartUpdateReportHandler extends ReportingCommandHandler
{
    public function __construct(
        private ReporterStart $start,
        private CurrentActor $actor,
        private AgentTextRenderer $texts,
    ) {}

    /**
     * @return Generator<int, StartAgentCommand|OpenInboxCommand|SendMessageCommand, string, string>
     */
    public function handle(StartUpdateReportCommand $command): Generator
    {
        $window = $this->start->window();

        $agentId = (yield from Child::run(new StartAgentCommand($this->start->agent())))->get();

        $reporter = ActorReference::forAgent($agentId);
        $run = ReporterRun::create($reporter, $window->from, $window->until);

        $job = $this->jobFor($window);

        $inboxId = (yield from Child::run(new OpenInboxCommand([$this->actor->actor(), $reporter])))->get();

        yield new SendMessageCommand($inboxId, $job);

        return $run->id;
    }

    private function jobFor(ReporterWindow $window): string
    {
        $values = [
            'from' => $window->from->toIso8601String(),
            'until' => $window->until->toIso8601String(),
        ];

        $template = AgentText::of('reporting.job', $values);

        return $this->texts->render($template);
    }
}
