<?php

declare(strict_types=1);

namespace Domain\Documents\Console\Commands;

use App\Bus\Attributes\Console\JournalRoute;
use App\CommandRules\Enums\JournalRouteType;
use App\Console\Concerns\RunsApiPipelines;
use App\Processes\Data\CommandReport;
use Domain\Documents\Api\DocumentApi;
use Illuminate\Console\Command;

#[JournalRoute(JournalRouteType::Write)]
final class ReportSettleCommand extends Command
{
    use RunsApiPipelines;

    protected $signature = 'report:settle {number} {--why= : Why the report needs no more attention}';

    protected $description = 'Settle a report as needing no more attention';

    protected $help = 'Example: php artisan report:settle 7 --why "Handled in task 12"';

    public function handle(DocumentApi $documents): int
    {
        $number = (string) $this->argument('number');

        return $this->runReport(function () use ($documents, $number): CommandReport {
            $documents->settleReport($number, (string) $this->option('why'));

            return CommandReport::ending(self::SUCCESS)->line("Settled {$number}.");
        });
    }
}
