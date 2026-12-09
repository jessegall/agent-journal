<?php

declare(strict_types=1);

namespace Domain\Reporting\Commands\StartUpdateReport;

use App\Accounts\Models\Account;
use App\Actors\ActorReference;
use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Dtos\AgentText;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Resolvers\Accounts\AccountResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Reporting\Commands\Support\ReportingCommandHandler;
use Domain\Reporting\Models\ReporterRun;
use Domain\Reporting\Resolvers\ReporterRunResolver;
use Domain\Reporting\Support\ReporterStart;
use Domain\Reporting\Support\ReporterWindow;
use Generator;
use Illuminate\Support\Collection;
use PhpOption\Option;

#[Atomic]
final readonly class StartUpdateReportHandler extends ReportingCommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ReporterRunResolver<Option<ReporterRun>>  $run
     * @param  AccountResolver<Collection<int, Account>>  $accounts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(ReporterRunResolver::NEWEST_WINDOW_FIRST)]
        private ReporterRunResolver $run,

        #[Many, Scoped(AccountResolver::BY_LABEL)]
        private AccountResolver $accounts,

        // ----------[ Dependencies ]----------

        private ReporterStart $start,
        private AgentTextRenderer $texts,

    ) {}

    /**
     * @return Generator<int, StartAgentCommand|OpenInboxCommand|SendMessageCommand, mixed, ReporterRun>
     */
    public function handle(StartUpdateReportCommand $command): Generator
    {
        $newestWindowEnd = $this->run->resolve()->map(static fn (ReporterRun $run) => $run->window_until);
        $accounts = $this->accounts->resolve()->map(static fn (Account $account) => $account->asResource());
        $window = $this->start->window($newestWindowEnd);
        $start = $this->start->agent($accounts);

        $agent = yield from $this->childResult(new StartAgentCommand($start));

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
