<?php

declare(strict_types=1);

namespace Tests\Support\InstallerWalk;

use RuntimeException;
use Tests\Support\Terminal\TerminalSession;
use Throwable;

/**
 * The user at the keyboard: runs the real install.sh in a real terminal on a machine of the route's world, waits for
 * each screen, knows it by its fixed texts, and presses what the route says there, or what a user takes to go on.
 */
final class InstallerWalker
{
    /**
     * The width.
     */
    private const int WIDTH = 140;

    /**
     * The height.
     */
    private const int HEIGHT = 45;

    /**
     * What the menu library writes each time it starts showing a screen: it turns bracketed paste on.
     */
    private const string SCREEN_START = "\e[?2004h";

    /**
     * What the menu library writes for each row it draws: it clears the row first.
     */
    private const string LINE_CLEAR = "\e[2K";

    /**
     * How long a screen's text stays the same before the user reads it as drawn.
     */
    private const float SETTLED_SECONDS = 0.4;

    /**
     * How long the user waits for the next screen, or for the installer to end, before calling the walk stuck.
     */
    private const float PATIENCE_SECONDS = 5.0;

    /**
     * How often one screen may show before the user leaves it, so a question asked again and again ends.
     */
    private const int MOST_VISITS = 4;

    /**
     * The poll microseconds.
     */
    private const int POLL_MICROSECONDS = 50_000;

    private readonly InstallerMachine $machine;

    private TerminalSession|null $session = null;

    /**
     * @var list<ScreenVisit>
     */
    private array $visits = [];

    /**
     * @var array<string, int>
     */
    private array $visitCounts = [];

    private int $overridesTaken = 0;

    private int $screensStarted = 0;

    private string|null $lastScreen = null;

    private bool $hasTakenLastMove = false;

    private bool $isStopped = false;

    public function __construct(private readonly InstallerRoute $route)
    {
        $this->machine = InstallerMachine::for($route->world);
    }

    /**
     * Walks the route through the installer and gives what it came to; the machine is gone afterwards.
     */
    public function walk(): WalkOutcome
    {
        try {
            return $this->walkOnMachine();
        } finally {
            $this->session?->close();

            $this->machine->dispose();
        }
    }

    /**
     * Starts the installer, walks its screens until it ends, and looks at the machine before and after.
     */
    private function walkOnMachine(): WalkOutcome
    {
        if ($this->route->heldCall !== null) {
            $this->machine->docker->holdAt($this->route->heldCall);
        }

        $before = $this->machine->look();
        $problem = null;
        $exitCode = null;
        $command = 'sh '.dirname(__DIR__, 3).'/install.sh';

        $this->session = new TerminalSession($command, $this->machine->environment(), self::WIDTH, self::HEIGHT);

        try {
            $this->walkScreens($this->session);

            $exitCode = $this->session->waitForExit(self::PATIENCE_SECONDS);
        } catch (Throwable $stuck) {
            $problem = $stuck->getMessage();
        }

        $shownAtEnd = rtrim($this->session->screen()->text());
        $output = self::withoutEscapeCodes($this->session->transcript());

        return new WalkOutcome(
            $this->route,
            $this->visits,
            $exitCode,
            $shownAtEnd,
            $output,
            $problem,
            $this->overridesTaken,
            $before,
            $this->machine->look(),
            $this->isStopped,
        );
    }

    /**
     * Takes a move on each screen as it shows, until the installer ends.
     */
    private function walkScreens(TerminalSession $session): void
    {
        while (true) {
            $screen = $this->nextScreen($session);

            if ($screen === null) {
                return;
            }

            $this->visits[] = new ScreenVisit($screen->key);

            if ($this->hasTakenLastMove && $this->route->stopsAtNextScreen) {
                $this->stop($session);

                return;
            }

            $this->visitCounts[$screen->key] = ($this->visitCounts[$screen->key] ?? 0) + 1;

            $overridesBefore = $this->overridesTaken;
            $move = $this->moveOn($screen);

            if ($move === null) {
                continue;
            }

            $this->typeFields($session, $screen);

            $this->press($session, $move);

            $last = array_key_last($this->visits);
            $isRouteMove = $this->overridesTaken > $overridesBefore;

            $this->hasTakenLastMove = $isRouteMove && $this->overridesTaken === count($this->route->overrides);

            $this->visits[$last] = $this->visits[$last]->withMove($move, $isRouteMove);
        }
    }

    /**
     * The next screen the installer shows once it is drawn: another screen than the last, or the same one started again;
     * none when the installer ended first.
     */
    private function nextScreen(TerminalSession $session): InstallerScreen|null
    {
        $deadline = microtime(true) + self::PATIENCE_SECONDS;
        $shown = null;
        $changedAt = microtime(true);
        $known = null;

        while (microtime(true) < $deadline) {
            if ($session->hasEnded()) {
                return null;
            }

            $text = $session->screen()->text();
            $transcript = $session->transcript();
            $started = substr_count($transcript, self::SCREEN_START);
            $lastStart = strrpos($transcript, self::SCREEN_START);
            $isDrawing = $lastStart !== false && str_contains(substr($transcript, $lastStart), self::LINE_CLEAR);

            if ($text !== $shown) {
                $shown = $text;
                $changedAt = microtime(true);
            }

            $shownScreen = $isDrawing ? InstallerScreenRegistry::identify($text) : null;
            $isNewScreen = $started > $this->screensStarted || $shownScreen?->key !== $this->lastScreen;
            $screen = $isNewScreen ? $shownScreen : null;
            $isSettled = microtime(true) - $changedAt >= self::SETTLED_SECONDS;
            $isSeenTwice = $screen !== null && $screen === $known;
            $isDrawn = $screen !== null && ($isSettled || ($screen->waitsForWork && $isSeenTwice));

            if ($isDrawn) {
                $this->screensStarted = $started;
                $this->lastScreen = $screen->key;

                return $screen;
            }

            $known = $screen;

            usleep(self::POLL_MICROSECONDS);
        }

        throw new RuntimeException("No known screen showed and the installer did not end:\n{$shown}");
    }

    /**
     * The move to take on the screen: the route's next one when it is for this screen, the way out of a screen that
     * keeps coming back, or the move that goes on; none on a screen that goes on by itself.
     */
    private function moveOn(InstallerScreen $screen): ScreenMove|null
    {
        $override = $this->route->overrides[$this->overridesTaken] ?? null;
        $visits = $this->visitCounts[$screen->key];

        if ($override !== null && $override->screen === $screen->key) {
            $this->overridesTaken++;

            if ($override->waitsForHold) {
                $this->waitForHold();
            }

            return $screen->move($override->move);
        }

        if ($visits > self::MOST_VISITS + 2) {
            throw new RuntimeException("The screen {$screen->key} keeps showing after the user left it.");
        }

        if ($visits > self::MOST_VISITS) {
            return $screen->exitMove();
        }

        return $screen->defaultMove();
    }

    /**
     * Waits until Docker holds the route's call, so the move is taken while that step runs.
     */
    private function waitForHold(): void
    {
        $deadline = microtime(true) + self::PATIENCE_SECONDS;

        while (! $this->machine->docker->isHolding()) {
            if (microtime(true) > $deadline) {
                throw new RuntimeException("The installer never made the call {$this->route->heldCall}.");
            }

            usleep(self::POLL_MICROSECONDS);
        }
    }

    /**
     * Types what the user types in the screen's fields at this visit, field by field from the first.
     */
    private function typeFields(TerminalSession $session, InstallerScreen $screen): void
    {
        $typed = $this->machine->typedAt($screen, $this->visitCounts[$screen->key]);

        if ($typed === []) {
            return;
        }

        foreach ($screen->fields as $position => $field) {
            if ($position > 0) {
                $session->press('tab');
            }

            if (isset($typed[$field])) {
                $session->press('ctrl+u');
                $session->press($typed[$field]);
            }
        }
    }

    /**
     * What a program wrote to the terminal without its codes for colours, the cursor and the screen, each code that
     * moves to another row read as a line end.
     */
    private static function withoutEscapeCodes(string $written): string
    {
        $linesApart = (string) preg_replace('/\e\[\d+;\d+H/', "\n", $written);

        return (string) preg_replace('/\e\[[0-9;?]*[A-Za-z~]|\e\][^\a]*\a|\e[()][A-Z0-9]|\e[=>78]/', '', $linesApart);
    }

    /**
     * Stops the installer with Ctrl+C, as a user may at any screen.
     */
    private function stop(TerminalSession $session): void
    {
        $session->press('ctrl+c');

        $this->isStopped = true;
    }

    /**
     * Presses the keys of the move, one after another.
     */
    private function press(TerminalSession $session, ScreenMove $move): void
    {
        foreach ($move->presses as $key) {
            $session->press($key);
        }
    }
}
