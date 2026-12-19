<?php

declare(strict_types=1);

namespace Tests\Screens;

use App\Engine\Testing\Attributes\WalkerTest;
use App\Engine\Testing\EngineTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InstallerWalk\FolderStatus;
use Tests\Support\InstallerWalk\InstallerRoute;
use Tests\Support\InstallerWalk\InstallerScenario;
use Tests\Support\InstallerWalk\InstallerScenarioGenerator;
use Tests\Support\InstallerWalk\InstallerScreenRegistry;
use Tests\Support\InstallerWalk\InstallerWalker;
use Tests\Support\InstallerWalk\InstallerWorld;
use Tests\Support\InstallerWalk\RouteOverride;
use Tests\Support\InstallerWalk\WalkOutcome;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The installer walked end to end on its real screens: install.sh runs in a real terminal, a user presses keys, and
 * only the slow or outside steps (Docker, sudo, the packages) are mocks. Each generated scenario ends, shows no
 * shell fault, and finishes with a journal or leaves nothing behind. Run with composer test:screens.
 */
#[WalkerTest]
#[TimeLimit(
    seconds: 900,
    reason: 'A walk runs the real installer in a terminal; the first walk to a screen may walk the routes before it.',
)]
final class InstallerScreensTest extends EngineTestCase
{
    /**
     * What a shell writes when a script itself is broken, looked for in everything the install wrote, during its
     * screens and after the last one, and what the Docker mock writes for a call nobody recorded.
     */
    private const string SHELL_FAULTS = '/: not found|syntax error|parameter not set|bad substitution|jq: error'
        .'|The recording has no response/i';

    /**
     * @return iterable<string, array{InstallerScenario}>
     */
    public static function scenarios(): iterable
    {
        foreach (InstallerScenarioGenerator::scenarios() as $name => $scenario) {
            yield $name => [$scenario];
        }
    }

    #[DataProvider('scenarios')]
    public function test_the_installer_keeps_its_promises_on_the_way(InstallerScenario $scenario): void
    {
        $outcome = $scenario->walk();

        if ($outcome === null) {
            $this->fail("No world shows the screen {$scenario->screen}: give InstallerWorld one that does.");
        }

        $report = $outcome->report();

        $this->assertNull($outcome->problem, $report);
        $this->assertTrue($outcome->hasTakenRoute(), "The walk never took every move of its route.\n{$report}");
        $this->assertSame([], $outcome->outputLinesMatching(self::SHELL_FAULTS), $report);
        $this->assertSame([], $outcome->temporaryLeftovers(), $report);
        $this->assertTrue($outcome->after->keepsUserFiles || ! $outcome->before->keepsUserFiles, $report);
        $this->assertKeepsInstalledJournals($outcome, $report);
        $this->assertQuitEnds($outcome, $report);

        if ($scenario->screen !== null) {
            $this->assertTrue($outcome->hasTaken($scenario->screen, (string) $scenario->move), $report);
        }

        if ($outcome->isStopped) {
            $this->assertNotNull($outcome->exitCode, $report);

            return;
        }

        if ($outcome->exitCode === 0) {
            $this->assertFinished($outcome, $report);
        } else {
            $this->assertUndone($outcome, $report);
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function domainWays(): iterable
    {
        yield 'a proxy' => ['item:proxy'];

        yield 'the cluster itself' => ['item:served'];
    }

    #[DataProvider('domainWays')]
    public function test_a_journal_in_a_cluster_is_opened_at_the_domain_typed(string $way): void
    {
        $route = new InstallerRoute(InstallerWorld::DockerReady, [
            new RouteOverride('install-where', 'item:cluster'),
            new RouteOverride('install-reach', $way),
        ]);

        $outcome = new InstallerWalker($route)->walk();
        $report = $outcome->report();

        $this->assertTrue($outcome->hasTakenRoute(), $report);
        $this->assertTrue($outcome->hasInstalledInCluster(), $report);
        $this->assertNotSame([], $outcome->outputLinesMatching('~https://journal\.example\.com/setup~'), $report);
    }

    /**
     * A journal that was finished before stays, unless the user confirmed replacing it.
     */
    private function assertKeepsInstalledJournals(WalkOutcome $outcome, string $report): void
    {
        foreach ($outcome->before->folders as $folder => $status) {
            $isKept = $status->isNot(FolderStatus::Finished) || $outcome->hasConfirmedReplacing();

            $this->assertTrue($isKept || $outcome->after->folder($folder)->is(FolderStatus::Finished), $report);
        }
    }

    /**
     * A quit is the last step the user takes: no screen shows after it.
     */
    private function assertQuitEnds(WalkOutcome $outcome, string $report): void
    {
        foreach ($outcome->visits as $position => $visit) {
            if ($visit->move?->isQuit() === true) {
                $this->assertSame(array_key_last($outcome->visits), $position, $report);
            }
        }
    }

    /**
     * A finished install ends on the screen that says it is done, with the installer's saved place forgotten and a
     * journal running, in its folder or in the cluster.
     */
    private function assertFinished(WalkOutcome $outcome, string $report): void
    {
        $screens = $outcome->screens();
        $last = InstallerScreenRegistry::of((string) end($screens));

        $this->assertTrue($last->isDone, $report);
        $this->assertFalse($outcome->after->keepsSavedStep, $report);

        if ($outcome->hasInstalledInCluster()) {
            $this->assertNotContains('compose up -d --no-build', $outcome->dockerCalls(), $report);

            return;
        }

        $this->assertNotSame([], $outcome->finishedFolders(), $report);
        $this->assertContains('compose up -d --no-build', $outcome->dockerCalls(), $report);
    }

    /**
     * An install that did not finish ends with a fault, never shows the done screen, and takes away what it made: its
     * folders, the containers and volumes it started there, and the Docker it installed.
     */
    private function assertUndone(WalkOutcome $outcome, string $report): void
    {
        $this->assertNotNull($outcome->exitCode, $report);
        $this->assertSame([], $outcome->foldersMadeAndKept(), $report);
        $this->assertTrue($outcome->before->hasDocker || ! $outcome->after->hasDocker, $report);

        foreach ($outcome->visits as $visit) {
            $this->assertFalse(InstallerScreenRegistry::of($visit->screen)->isDone, $report);
        }

        $calls = $outcome->dockerCalls();
        $started = array_keys(array_filter($calls, self::startsContainers(...)));
        $removed = array_keys($calls, 'compose down --volumes --remove-orphans', true);
        $hadFolder = array_filter($outcome->before->folders, self::isThere(...)) !== [];

        if ($started !== [] && ! $hadFolder) {
            $this->assertGreaterThan(max($started), max([-1, ...$removed]), $report);
        }
    }

    /**
     * Whether the docker call starts containers.
     */
    private static function startsContainers(string $call): bool
    {
        return str_starts_with($call, 'compose up');
    }

    /**
     * Whether the folder held anything.
     */
    private static function isThere(FolderStatus $status): bool
    {
        return $status->isNot(FolderStatus::Absent);
    }
}
