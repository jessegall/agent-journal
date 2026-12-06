<?php

declare(strict_types=1);

namespace Domain\Reporting\Support\Mcp;

use App\Actors\Contracts\CurrentActor;
use App\Mcp\Contracts\NumberedPageReader;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ListedPage;
use App\Mcp\Support\ToolArguments;
use App\Records\Contracts\ChangeFeed;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Reporting\Exceptions\ReporterRunMissing;
use Domain\Reporting\Models\ReporterRun;
use Domain\Reporting\Resolvers\ReporterRunResolver;

/**
 * The changes in the window of the caller's running update report, a page at a time.
 */
final readonly class ReporterChangesReadResult
{
    public const string TOOL = 'reporter_changes_read';

    public const int PER_PAGE = 50;

    public function __construct(
        private CurrentActor $actor,
        private ChangeFeed $feed,
        private NumberedPageReader $pages,
        #[Resolver]
        private ReporterRunResolver $reporterRunResolver,
    ) {}

    /**
     * @throws ReporterRunMissing when the caller runs no update report
     */
    public function read(ToolArguments $arguments): ToolResult
    {
        $reporter = $this->actor->actor();
        $run = $this->reporterRunResolver->runningOf($reporter)->optional()->resolve()->getOrElse(null);

        if ($run === null) {
            throw ReporterRunMissing::forActor($reporter);
        }

        return $this->pages->reply(
            self::TOOL,
            $arguments,
            fn (ToolArguments $initialArguments) => ['page' => $initialArguments->positiveIntegerOr('page', 1)],
            fn (ToolArguments $filters) => $this->page($run, $filters->positiveInteger('page')),
        );
    }

    private function page(ReporterRun $run, int $page): ListedPage
    {
        $changes = $this->feed->changesBetween($run->window_from, $run->window_until);
        $shown = array_slice($changes, ($page - 1) * self::PER_PAGE, self::PER_PAGE);
        $cards = [];

        foreach ($shown as $index => $change) {
            $cards["change-{$index}"] = [
                'record' => $change->reference,
                'change' => $change->type->value,
                'at' => $change->at->toIso8601String(),
                'summary' => $change->summary,
            ];
        }

        return new ListedPage($cards, $page, self::PER_PAGE, count($changes));
    }
}
