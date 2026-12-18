<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Dto\ScreenRead;

/**
 * The connection to a program running in a terminal: the journal types into it and reads what it paints, never parsing
 * the screen.
 */
interface TerminalConnection
{
    /**
     * Types the text into the terminal as it is, keys such as Enter included.
     */
    public function type(string $text): void;

    /**
     * What the program painted within the given seconds, and whether it still runs.
     */
    public function readScreen(float $seconds): ScreenRead;

    /**
     * Ends the program and closes the connection.
     */
    public function close(): void;
}
