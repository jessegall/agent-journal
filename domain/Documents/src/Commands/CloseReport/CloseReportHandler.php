<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseReport;

use App\Support\RecordReference;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Resolvers\ReportResolver;
use Domain\Documents\Support\RecordChangeGuard;
use Domain\Documents\Support\RecordSettler;

final readonly class CloseReportHandler extends DocumentCommandHandler
{
    public function __construct(
        private RecordChangeGuard $changes,
        private RecordSettler $settling,
        #[Resolver(lock: true)]
        private ReportResolver $reportResolver,
    ) {}

    public function handle(CloseReportCommand $command): void
    {
        $report = $this->reportResolver->forReference(RecordReference::idOrNumber($command->reportReference))->resolve();

        $this->changes->requireChangeOf($report);

        $this->settling->settle($report, $command->dispatchedBy(), $command->reason, null);
    }
}
