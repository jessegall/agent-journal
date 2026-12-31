<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Options\Option;
use Carbon\CarbonImmutable;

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
     * Whether the driver writes something or ends before the moment.
     */
    public function hasLineBefore(CarbonImmutable $moment): bool;

    /**
     * Ends what the driver reads, as a closed standard input, while its answer is still read.
     */
    public function endInput(): void;

    /**
     * Closes the connection after a turn that ended well, and leaves the driver open for the next one when it may stay.
     */
    public function letGo(): void;

    /**
     * Closes the connection to the driver, which ends it.
     */
    public function close(): void;
}
