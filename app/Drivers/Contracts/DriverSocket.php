<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

/**
 * The Unix socket a driver the journal started serves its standard input and output on.
 */
interface DriverSocket
{
    /**
     * The open stream to the driver, connecting when it is not open yet.
     *
     * @return resource
     */
    public function stream();

    /**
     * Closes the stream and ends what the driver ran in, when that ends with it.
     */
    public function close(): void;
}
