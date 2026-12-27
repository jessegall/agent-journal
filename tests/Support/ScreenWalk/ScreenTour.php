<?php

declare(strict_types=1);

namespace Tests\Support\ScreenWalk;

use Closure;
use Generator;
use RuntimeException;
use Tests\Support\Terminal\TerminalSession;
use Throwable;

/**
 * Walks a script through every screen it can reach: each walk starts it on a fresh machine and takes, on every screen, a
 * move nobody took yet, until no move is left.
 */
final class ScreenTour
{
    private const int WIDTH = 140;

    private const int HEIGHT = 45;

    /**
     * How many moves one walk takes at most before the user stops the script with Ctrl+C.
     */
    private const int MOST_MOVES = 60;

    /**
     * The sign of the row the cursor stands on.
     */
    private const string CURSOR = '›';

    /**
     * How long the user waits before looking again whether the cursor moved.
     */
    private const int LOOK_MICROSECONDS = 20_000;

    /**
     * The most characters a person types by hand; anything longer is pasted.
     */
    private const int TYPED_LENGTH = 24;

    public readonly ScreenMap $map;

    /**
     * @param  Closure(): TouredMachine  $machines  a fresh machine for each walk
     * @param  Closure(WalkedScreen, int): (ScreenMove|null)  $passingMoves  the move on a screen a walk only passes, on
     *                                                                       that visit of it; none on one it tours
     */
    public function __construct(private readonly Closure $machines, private readonly Closure $passingMoves)
    {
        $this->map = new ScreenMap();
    }

    /**
     * Each walk of the tour, until every move was taken or a walk takes none that is new. Its machine stays until the next
     * walk is asked for.
     *
     * @return Generator<int, TourWalk>
     */
    public function walks(): Generator
    {
        do {
            $taken = $this->map->takenCount();

            $machine = ($this->machines)();

            try {
                yield $this->walkOn($machine);
            } finally {
                $machine->dispose();
            }
        } while ($this->map->untakenMoves() !== [] && $this->map->takenCount() > $taken);
    }

    /**
     * Walks the script on the machine until it ends, and gives what it came to.
     */
    private function walkOn(TouredMachine $machine): TourWalk
    {
        $session = new TerminalSession($machine->command(), $machine->environment(), self::WIDTH, self::HEIGHT);
        $visits = [];
        $exitCode = null;
        $problem = null;

        try {
            foreach ($this->visitsIn($session, $machine) as $visit) {
                $visits[] = $visit;
            }

            $exitCode = $session->waitForExit(ScreenReader::PATIENCE_SECONDS);
        } catch (Throwable $stuck) {
            $problem = $stuck->getMessage();
        }

        $output = ScreenReader::withoutEscapeCodes($session->transcript());
        $shownAtEnd = rtrim($session->screen()->text());

        $session->close();

        return new TourWalk(
            $visits,
            $exitCode,
            $output,
            $shownAtEnd,
            $problem,
            $machine->leftovers(),
        );
    }

    /**
     * Each screen the script shows with the move taken there, until it ends.
     *
     * @param  TerminalSession  $session
     * @param  TouredMachine  $machine
     * @return Generator<int, ScreenVisit>
     */
    private function visitsIn(TerminalSession $session, TouredMachine $machine): Generator
    {
        $reader = new ScreenReader($session, $machine->screenShowing(...), $machine->attend(...));
        $last = null;
        $move = null;
        $visits = [];

        for ($moves = 0; $moves < self::MOST_MOVES; $moves++) {
            $screen = $reader->next();

            if ($last !== null) {
                $this->map->note($last, $move, $screen);
            }

            if ($screen === null) {
                return;
            }

            $visit = $visits[$screen->key] = ($visits[$screen->key] ?? 0) + 1;
            $passingMove = ($this->passingMoves)($screen, $visit);
            $last = $screen;

            if ($passingMove === null) {
                $this->map->add($screen);
                $this->leaveOutHiddenRows($session, $screen);
            }

            $move = $passingMove ?? $this->map->moveOn($screen);

            yield new ScreenVisit($screen->key, $move);

            self::typeFields($session, $screen, $machine->typedAt($screen, $visit));

            self::pressKeysOf($session, $screen, $move);
        }

        $session->press('ctrl+c');
    }

    /**
     * Notes the moves of the rows this screen does not show now as taken, as nobody can choose them.
     */
    private function leaveOutHiddenRows(TerminalSession $session, WalkedScreen $screen): void
    {
        $shown = $session->screen()->text();

        foreach ($screen->moves as $move) {
            $hasFixedLabel = ! str_contains($move->label, '{');

            if ($move->mayBeHidden && $hasFixedLabel && ! str_contains($shown, $move->label)) {
                $this->map->note($screen, $move);
            }
        }
    }

    /**
     * Fills the values into their fields, over what each holds: a long one, such as a folder, is pasted.
     *
     * @param  TerminalSession  $session
     * @param  WalkedScreen  $screen
     * @param  array<string, string>  $typed
     */
    private static function typeFields(TerminalSession $session, WalkedScreen $screen, array $typed): void
    {
        if ($typed === []) {
            return;
        }

        foreach ($screen->fields as $position => $field) {
            if ($position > 0) {
                $session->press('tab');
            }

            if (isset($typed[$field])) {
                $session->press('ctrl+u');

                self::fillIn($session, $typed[$field]);
            }
        }
    }

    /**
     * Types a short text by hand and pastes a long one.
     */
    private static function fillIn(TerminalSession $session, string $text): void
    {
        if (strlen($text) > self::TYPED_LENGTH) {
            $session->paste($text);
        } else {
            $session->press($text);
        }
    }

    /**
     * Takes the move as a user does: the cursor goes down to its row first when it is the move of a row.
     */
    private static function pressKeysOf(TerminalSession $session, WalkedScreen $screen, ScreenMove $move): void
    {
        $isItemMove = str_starts_with($move->key, 'item:') && ! str_contains($move->label, '{');

        if (! $isItemMove) {
            foreach ($move->presses as $key) {
                $session->press($key);
            }

            return;
        }

        $steps = count($screen->moves) + count($screen->fields);

        while ($steps-- > 0 && ! self::standsOn($session, $move->label)) {
            self::moveDown($session);
        }

        if (! self::standsOn($session, $move->label)) {
            throw new RuntimeException("The screen {$screen->key} shows no {$move->label}.");
        }

        $session->press('enter');
    }

    /**
     * Presses the down key and looks until the cursor moved, as a busy machine draws it later.
     */
    private static function moveDown(TerminalSession $session): void
    {
        $before = $session->screen()->text();
        $deadline = microtime(true) + ScreenReader::PATIENCE_SECONDS;

        $session->press('down');

        do {
            usleep(self::LOOK_MICROSECONDS);
        } while ($session->screen()->text() === $before && microtime(true) < $deadline);
    }

    /**
     * Whether the cursor stands on the row or the button with the label: the label follows its sign, with no
     * other word between them.
     */
    private static function standsOn(TerminalSession $session, string $label): bool
    {
        $pattern = '/'.self::CURSOR.'[^\p{L}\p{N}\n]*'.preg_quote($label, '/').'/u';

        return preg_match($pattern, $session->screen()->text()) === 1;
    }
}
