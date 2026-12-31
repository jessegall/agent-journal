<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\Some;
use Closure;
use Domain\Plugins\Data\CheckCoverageData;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\ReportedFinding;
use Domain\Plugins\Enums\CheckRunState;
use Tests\Drivers\SeenDocker;

/**
 * Runs the scanner of the line counter as a container that prints the report the test gives, beside containers that
 * print what the test says of every other one.
 */
trait ScansWithImage
{
    private const string SCANNER = 'ghcr.io/acme/line-counter@sha256:'
        .'0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    private const array SCANNER_CHECKER = [
        'image' => self::SCANNER,
        'command' => ['lines', 'scan', '{project}'],
    ];

    /**
     * What the scanner prints when it starts; a report that passed until the test gives another.
     *
     * @var Closure(ShortLivedContainer): ContainerResult
     */
    private Closure $scanner;

    /**
     * Has every scan from now on print the report.
     */
    private function scannerPrints(CheckReport $report): void
    {
        $this->scanner = fn (): ContainerResult => self::printedResult($report);
    }

    /**
     * Fakes the containers: the scanner's prints its report, every other one the text given.
     */
    private function runContainers(string $printed): void
    {
        if (! isset($this->scanner)) {
            $this->scannerPrints(new CheckReport(CheckRunState::Passed, [], CheckCoverageData::from([])));
        }

        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(function (ShortLivedContainer $container) use ($printed): ContainerResult {
            if ($container->start->image === self::SCANNER) {
                return ($this->scanner)($container);
            }

            return new ContainerResult(new Some(0), $printed);
        });

        $this->app->instance(ShortLivedContainerRunner::class, $containers);

        if (! property_exists($this, 'docker')) {
            $this->app->instance(DockerService::class, new SeenDocker());
        }
    }

    /**
     * How a scanner that printed the report ended.
     */
    private static function printedResult(CheckReport $report): ContainerResult
    {
        $findings = array_map(static fn (ReportedFinding $finding): array => [
            'rule' => $finding->rule,
            'path' => $finding->path,
            'line' => $finding->line,
            'text' => $finding->text,
        ], $report->findings);

        $unchecked = [];

        foreach ($report->coverage->missedFiles() as $reason => $paths) {
            foreach ($paths as $path) {
                $unchecked[] = [
                    'path' => $path,
                    'reason' => $reason,
                ];
            }
        }

        $printed = [
            'version' => 1,
            'complete' => $report->state !== CheckRunState::Incomplete,
            'rules' => [
                'checked' => $report->coverage->checked,
                'skipped' => [],
            ],
            'files' => [
                'checked' => $report->coverage->files,
                'unchecked' => $unchecked,
            ],
            'findings' => $findings,
        ];

        return new ContainerResult(new Some(0), (string) json_encode($printed));
    }
}
