<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Options\Option;

/**
 * The lines going to and coming from one started program.
 */
interface ProgramConnection
{
    /**
     * Writes a line to the program.
     */
    public function write(string $line): void;

    /**
     * The next line the program wrote; none once it has ended.
     *
     * @return Option<string>
     */
    public function readLine(): Option;

    /**
     * Ends what the program reads, as a closed standard input, while its answer is still read.
     */
    public function endInput(): void;

    /**
     * Closes the connection to the program.
     */
    public function close(): void;
}
