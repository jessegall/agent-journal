<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Drivers\Dto\ScreenRead;

/**
 * The connection to a driver running in a terminal: the journal types into it and reads what it paints, never parsing
 * the screen.
 */
interface TerminalConnection
{
    /**
     * Types the text into the terminal as it is, keys such as Enter included.
     */
    public function type(string $text): void;

    /**
     * How long a read waits for the driver to paint, in seconds; one that painted nothing by then is quiet.
     */
    public const float QUIET_SECONDS = 0.5;

    /**
     * What the driver painted within that time, and whether it still runs.
     */
    public function readScreen(): ScreenRead;

    /**
     * Ends the driver and closes the connection.
     */
    public function close(): void;
}
