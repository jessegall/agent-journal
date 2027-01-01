<?php

declare(strict_types=1);

namespace Tests\Support\ScreenWalk;

/**
 * The machine one walk of a tour runs a script on: what it starts with, the screens it knows and what it leaves behind.
 */
interface TouredMachine
{
    /**
     * The command the walk starts.
     */
    public function command(): string;

    /**
     * The environment the command runs in.
     *
     * @return array<string, string>
     */
    public function environment(): array;

    /**
     * The screen whose texts the terminal shows; none when no screen fits.
     */
    public function screenShowing(string $shown): WalkedScreen|null;

    /**
     * What the user types into the fields of the screen on that visit of it, by the name of the field.
     *
     * @param  WalkedScreen  $screen
     * @param  int  $visit
     * @return array<string, string>
     */
    public function typedAt(WalkedScreen $screen, int $visit): array;

    /**
     * Does what waits on the machine, such as answering a request the script made, and names each thing it did.
     *
     * @return list<string>
     */
    public function attend(): array;

    /**
     * The files the walk left that were not there before it.
     *
     * @return list<string>
     */
    public function leftovers(): array;

    /**
     * Stops what the machine started and removes it.
     */
    public function dispose(): void;
}
