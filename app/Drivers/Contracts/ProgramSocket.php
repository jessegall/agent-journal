<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

/**
 * The Unix socket a program the journal started serves its standard input and output on.
 */
interface ProgramSocket
{
    /**
     * The open stream to the program, connecting when it is not open yet.
     *
     * @return resource
     */
    public function stream();

    /**
     * Closes the stream and ends what the program ran in, when that ends with it.
     */
    public function close(): void;
}
