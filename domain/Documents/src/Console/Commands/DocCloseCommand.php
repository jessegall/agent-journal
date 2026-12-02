<?php

declare(strict_types=1);

namespace Domain\Documents\Console\Commands;

use App\Bus\Attributes\Console\JournalRoute;
use App\CommandRules\Enums\JournalRouteType;
use App\Console\Concerns\RunsApiPipelines;
use App\Processes\Data\CommandReport;
use Domain\Documents\Api\DocumentApi;
use Domain\Documents\Console\Commands\Support\DraftTokens;
use Illuminate\Console\Command;

#[JournalRoute(JournalRouteType::Write)]
final class DocCloseCommand extends Command
{
    use RunsApiPipelines;

    protected $signature = 'doc:close {number}';

    protected $description = 'Close the open draft of a document; a changed text becomes its next revision';

    protected $help = 'Example: php artisan doc:close 4 publishes your changes as the next revision; an unchanged draft adds none';

    public function handle(DocumentApi $documents, DraftTokens $drafts): int
    {
        $number = (int) $this->argument('number');
        $held = $drafts->of($number);

        if ($held === null) {
            $this->error("No draft of doc {$number} is open here; open it first with doc:open {$number}.");

            return self::FAILURE;
        }

        return $this->runReport(function () use ($documents, $drafts, $number, $held): CommandReport {
            $closed = $documents->closeDocument((string) $number, $held['token'], version: $held['version']);
            $drafts->forget($number);

            return CommandReport::ending(self::SUCCESS)->line($closed->isPublished
                ? "Closed doc {$number} as revision {$closed->revisionNumber}."
                : "Closed doc {$number} with no change; it stays at revision {$closed->revisionNumber}.");
        });
    }
}
