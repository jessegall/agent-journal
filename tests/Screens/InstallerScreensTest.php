<?php

declare(strict_types=1);

namespace Tests\Screens;

use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;
use Tests\Support\InstallerWalk\FolderStatus;
use Tests\Support\InstallerWalk\InstallerMachine;
use Tests\Support\InstallerWalk\InstallerScreenRegistry;
use Tests\Support\InstallerWalk\InstallerWorld;
use Tests\Support\InstallerWalk\WalkOutcome;
use Tests\Support\ScreenWalk\PlainWalk;
use Tests\Support\ScreenWalk\ScreenMove;
use Tests\Support\ScreenWalk\ScreenReport;
use Tests\Support\ScreenWalk\ScreenTour;
use Tests\Support\ScreenWalk\TourWalk;
use Tests\Support\ScreenWalk\WalkedScreen;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The installer walked end to end on its real screens: install.sh runs in a real terminal, a user presses keys, and
 * only the slow or outside steps (Docker, sudo, the packages) are mocks. Each generated scenario ends, shows no
 * shell fault, and finishes with a journal or leaves nothing behind. Run with composer test:screens.
 */
#[WalkerTest]
#[TimeLimit(
    seconds: 900,
    reason: 'A tour starts the real installer in a terminal again until every move of its screens was taken.',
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
     * A docker call of each step an install goes through, held while the user quits.
     */
    private const array STEP_CALLS = [
        'Preparing' => 'info --format {{.SecurityOptions}}',
        'Downloading' => 'compose pull --ignore-buildable',
        'Installing' => 'compose up -d --wait postgres',
        'Starting' => 'compose exec -T app php artisan migrate --force',
    ];

    private InstallerMachine|null $machine = null;

    /**
     * @return iterable<string, array{InstallerWorld}>
     */
    public static function worlds(): iterable
    {
        foreach (InstallerWorld::cases() as $world) {
            yield $world->value => [$world];
        }
    }

    #[DataProvider('worlds')]
    public function test_every_move_of_the_worlds_screens_ends_well(InstallerWorld $world): void
    {
        $tour = new ScreenTour(fn (): InstallerMachine => $this->machineOf($world), $world->passingMove(...));
        $screens = [];
        $moves = 0;

        foreach ($tour->walks() as $walk) {
            $outcome = $this->outcomeOf($walk);

            $this->assertKeepsPromises($outcome);

            array_push($screens, ...$outcome->screens());

            $moves += count($walk->visits);
        }

        ScreenReport::add('The installer', $screens, $moves);

        $this->assertSame([], $tour->map->untakenMoves());
        $this->assertSame([], array_diff($world->screens(), $tour->map->screens()));
    }

    public function test_every_screen_of_the_installer_has_a_world_that_is_there_for_it(): void
    {
        $screens = [];

        foreach (InstallerWorld::cases() as $world) {
            array_push($screens, ...$world->screens());
        }

        $this->assertEqualsCanonicalizing(array_keys(InstallerScreenRegistry::all()), $screens);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function steps(): iterable
    {
        foreach (self::STEP_CALLS as $step => $call) {
            yield $step => [$call];
        }
    }

    #[DataProvider('steps')]
    public function test_quitting_during_a_step_undoes_the_install(string $call): void
    {
        $machine = $this->machineOf(InstallerWorld::DockerReady);

        $machine->docker->holdAt($call);

        $outcome = $this->walkOnce($machine, static function (
            WalkedScreen $screen,
            int $visit,
        ) use ($machine): ScreenMove {
            if ($screen->key !== 'install-progress' || $visit > 1) {
                return $screen->defaultMove();
            }

            $machine->waitForHold();

            return $screen->move('key:escape');
        });

        $this->assertKeepsPromises($outcome);
        $this->assertNotSame(0, $outcome->walk->exitCode, $outcome->report());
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
        $world = InstallerWorld::ClusterReady;

        $outcome = $this->walkOnce($this->machineOf($world), static fn (
            WalkedScreen $screen,
        ): ScreenMove => match ($screen->key) {
            'install-where' => $screen->move('item:cluster'),
            'install-reach' => $screen->move($way),
            default => $screen->defaultMove(),
        });

        $this->assertKeepsPromises($outcome);
        $this->assertTrue($outcome->hasInstalledInCluster(), $outcome->report());

        $this->assertNotSame(
            [],
            $outcome->walk->outputLinesMatching('~https://journal\.example\.com/setup~'),
            $outcome->report(),
        );
    }

    public function test_a_plain_terminal_writes_each_step_of_the_install(): void
    {
        $machine = $this->machineOf(InstallerWorld::DockerReady);

        $machine->docker->holdAt(self::STEP_CALLS['Installing']);

        $walk = new PlainWalk($machine);

        try {
            $firstChoice = '1. '.__('core.terminal_menus.offline.install_where_menu.machine');
            $walk->pressEnterUntil($firstChoice, __('core.terminal_texts.menu.press_enter'));
            $walk->choose('Your machine');
            $walk->choose(__('core.terminal_menus.offline.install_sharing_menu.private'));

            foreach (['Folder', 'Web address', 'Name'] as $field) {
                $walk->answer($field);
            }

            $walk->waitFor("\nInstalling\n");

            $machine->docker->release();

            $walk->choose('Finish and keep cache');

            $this->assertSame(0, $walk->end());
        } finally {
            $walk->close();
        }
    }

    /**
     * A fresh machine of the world.
     */
    private function machineOf(InstallerWorld $world): InstallerMachine
    {
        return $this->machine = InstallerMachine::for($world);
    }

    /**
     * What the one walk on the machine came to, the move on each screen chosen by the function.
     *
     * @param  InstallerMachine  $machine
     * @param  Closure(WalkedScreen, int): ScreenMove  $moves
     * @return WalkOutcome
     */
    private function walkOnce(InstallerMachine $machine, Closure $moves): WalkOutcome
    {
        $tour = new ScreenTour(static fn (): InstallerMachine => $machine, $moves);

        foreach ($tour->walks() as $walk) {
            return $this->outcomeOf($walk);
        }

        $this->fail('The installer was never walked.');
    }

    /**
     * What the walk came to on the machine it was made on, which still stands.
     */
    private function outcomeOf(TourWalk $walk): WalkOutcome
    {
        $outcome = $this->machine?->outcomeOf($walk);

        $this->assertNotNull($outcome);

        return $outcome;
    }

    /**
     * The installer ended, without a fault of the shell or a call nobody recorded, left no temporary file, kept the user's
     * files and the journals that were there, and either finished or undid what it made.
     */
    private function assertKeepsPromises(WalkOutcome $outcome): void
    {
        $report = $outcome->report();

        $this->assertNull($outcome->walk->problem, $report);
        $this->assertNotNull($outcome->walk->exitCode, $report);
        $this->assertSame([], $outcome->walk->outputLinesMatching(self::SHELL_FAULTS), $report);
        $this->assertSame([], $outcome->walk->leftovers, $report);
        $this->assertTrue($outcome->after->keepsUserFiles || ! $outcome->before->keepsUserFiles, $report);

        $this->assertKeepsInstalledJournals($outcome, $report);

        if ($outcome->walk->exitCode === 0) {
            $this->assertFinished($outcome, $report);
        } else {
            $this->assertUndone($outcome, $report);
        }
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
        $this->assertSame([], $outcome->foldersMadeAndKept(), $report);
        $this->assertTrue($outcome->before->hasDocker || ! $outcome->after->hasDocker, $report);

        foreach ($outcome->walk->visits as $visit) {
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
