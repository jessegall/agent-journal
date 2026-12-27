<?php

declare(strict_types=1);

namespace Tests\Support\ScreenWalk;

/**
 * The screens a tour has seen, the moves nobody took there yet, and the screen each taken move led to.
 */
final class ScreenMap
{
    /**
     * What stands between the screen and its moves in the name of a position.
     */
    private const string SEPARATOR = ' | ';

    /**
     * The moves nobody took, by the screen and the move.
     *
     * @var array<string, array<string, ScreenMove>>
     */
    private array $untaken = [];

    /**
     * The moves each position offers. A screen that offers other moves than before, such as a Send once a file is chosen, is
     * another position.
     *
     * @var array<string, list<string>>
     */
    private array $movesAt = [];

    /**
     * The position each move taken at a position led to.
     *
     * @var array<string, array<string, string>>
     */
    private array $leadsTo = [];

    /**
     * The moves taken, by the screen and the move.
     *
     * @var array<string, array<string, true>>
     */
    private array $taken = [];

    /**
     * Adds the screen, with each of its moves nobody took before.
     */
    public function add(WalkedScreen $screen): void
    {
        $moves = self::movesOf($screen);

        $this->taken[$screen->key] ??= [];

        $this->untaken[$screen->key] ??= [];
        $this->untaken[$screen->key] += array_diff_key($moves, $this->taken[$screen->key]);

        $this->movesAt[self::positionOf($screen)] = array_keys($moves);
    }

    /**
     * Notes which screen the move led to, none for one that ended the script, and that it was taken on a screen the tour is
     * for. A screen it only passes stands on the map too, as the way to the others may lie through it.
     */
    public function note(WalkedScreen $screen, ScreenMove $move, WalkedScreen|null $next = null): void
    {
        if (isset($this->taken[$screen->key])) {
            unset($this->untaken[$screen->key][$move->key]);

            $this->taken[$screen->key][$move->key] = true;
        }

        if ($next !== null) {
            $this->leadsTo[self::positionOf($screen)][$move->key] = self::positionOf($next);
        }
    }

    /**
     * The move to take on the screen: one nobody took, those that leave last; else the first on the shortest way to a
     * screen that still has one; else the way out.
     */
    public function moveOn(WalkedScreen $screen): ScreenMove
    {
        $moves = self::movesOf($screen);
        $untaken = array_intersect_key($this->untaken[$screen->key], $moves);
        $staying = array_filter($untaken, self::isStaying(...));
        $first = [...$staying, ...$untaken];

        if ($first !== []) {
            return array_first($first);
        }

        $towards = $this->moveTowardsUntaken($screen);

        if ($towards === null) {
            return $screen->exitMove();
        }

        return $moves[$towards];
    }

    /**
     * Every screen seen, by its key.
     *
     * @return list<string>
     */
    public function screens(): array
    {
        return array_keys($this->taken);
    }

    /**
     * How many moves were taken.
     */
    public function takenCount(): int
    {
        return array_sum(array_map(count(...), $this->taken));
    }

    /**
     * Each move nobody took, as its screen and what it is called.
     *
     * @return list<string>
     */
    public function untakenMoves(): array
    {
        $names = [];

        foreach ($this->untaken as $screen => $moves) {
            foreach ($moves as $move) {
                $names[] = "{$screen} [{$move->label}]";
            }
        }

        return $names;
    }

    /**
     * The key of the first move on the shortest known way from the screen to one with a move nobody took; none when no
     * way is known.
     */
    private function moveTowardsUntaken(WalkedScreen $screen): string|null
    {
        $start = self::positionOf($screen);
        $firstMoves = [$start => null];
        $unvisited = [$start];

        while ($unvisited !== []) {
            $position = array_shift($unvisited);

            if ($this->hasUntakenAt($position)) {
                return $firstMoves[$position];
            }

            foreach ($this->leadsTo[$position] ?? [] as $move => $next) {
                if (! array_key_exists($next, $firstMoves)) {
                    $firstMoves[$next] = $firstMoves[$position] ?? $move;

                    $unvisited[] = $next;
                }
            }
        }

        return null;
    }

    /**
     * Whether the position offers a move nobody took on its screen.
     */
    private function hasUntakenAt(string $position): bool
    {
        $screen = strstr($position, self::SEPARATOR, true);
        $untaken = array_keys($this->untaken[$screen] ?? []);

        return array_intersect($this->movesAt[$position] ?? [], $untaken) !== [];
    }

    /**
     * The position the screen is with the moves it offers now.
     */
    private static function positionOf(WalkedScreen $screen): string
    {
        return $screen->key.self::SEPARATOR.implode(' ', array_keys(self::movesOf($screen)));
    }

    /**
     * The moves of the screen by their keys.
     *
     * @param  WalkedScreen  $screen
     * @return array<string, ScreenMove>
     */
    private static function movesOf(WalkedScreen $screen): array
    {
        return array_column($screen->moves, null, 'key');
    }

    /**
     * Whether the move keeps the script going.
     */
    private static function isStaying(ScreenMove $move): bool
    {
        return ! $move->isLeaving();
    }
}
