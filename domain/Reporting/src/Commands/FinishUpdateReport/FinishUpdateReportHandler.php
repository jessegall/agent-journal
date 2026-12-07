<?php

declare(strict_types=1);

namespace Domain\Reporting\Commands\FinishUpdateReport;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Bus\Attributes\Atomic;
use App\Bus\Attributes\RunContext;
use App\Bus\Enums\CommandEntry;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Reporting\Commands\Support\ReportingCommandHandler;
use Domain\Reporting\Models\ReporterRun;
use Domain\Reporting\Resolvers\ReporterRunResolver;
use Generator;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(ReporterRun::class, [new PredicateScope('ofReporter', new Bind('author')), new PredicateScope('running')])]

// ----------[ Attributes ]----------

#[Atomic]
#[RunContext(CommandEntry::Application, 'update report')]

final readonly class FinishUpdateReportHandler extends ReportingCommandHandler
{
    /**
     * @param  ReporterRunResolver<Option<ReporterRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private ReporterRunResolver $run,

    ) {}

    /**
     * @return Generator<int, StopAgentCommand, mixed, void>
     */
    public function handle(FinishUpdateReportCommand $command): Generator
    {
        $found = $this->run->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $run = $found->get();

        $run->fileReport($command->reportId);

        yield new StopAgentCommand($command->author->actorId());
    }
}
