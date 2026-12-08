<?php

declare(strict_types=1);

namespace Domain\Reporting\Commands\StartUpdateReport;

use App\Actors\ActorReference;
use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Dtos\AgentText;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use Domain\Reporting\Commands\Support\ReportingCommandHandler;
use Domain\Reporting\Models\ReporterRun;
use Domain\Reporting\Support\ReporterStart;
use Domain\Reporting\Support\ReporterWindow;
use Generator;

#[Atomic]
final readonly class StartUpdateReportHandler extends ReportingCommandHandler
{
    use InteractsWithBus;

    public function __construct(
        private ReporterStart $start,
        private AgentTextRenderer $texts,
    ) {}

    /**
     * @return Generator<int, StartAgentCommand|OpenInboxCommand|SendMessageCommand, mixed, ReporterRun>
     */
    public function handle(StartUpdateReportCommand $command): Generator
    {
        $window = $this->start->window();

        $agent = yield from $this->childResult(new StartAgentCommand($this->start->agent()));

        $reporter = ActorReference::forAgent($agent->id);
        $run = ReporterRun::create($reporter, $window->from, $window->until);
        $job = $this->jobFor($window);

        $inbox = yield from $this->childResult(new OpenInboxCommand([$command->actor(), $reporter]));

        $inboxId = $inbox->id;

        yield new SendMessageCommand($inboxId, $job);

        return $run;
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
