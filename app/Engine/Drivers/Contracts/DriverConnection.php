<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Options\Option;

/**
 * The lines going to and coming from one started driver.
 */
interface DriverConnection
{
    /**
     * Writes a line to the driver.
     */
    public function write(string $line): void;

    /**
     * The next line the driver wrote; none once it has ended.
     *
     * @return Option<string>
     */
    public function readLine(): Option;

    /**
     * Ends what the driver reads, as a closed standard input, while its answer is still read.
     */
    public function endInput(): void;

    /**
     * Closes the connection to the driver.
     */
    public function close(): void;
}
