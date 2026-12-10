<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use PhpOption\Option;

/**
 * The lines going to and coming from one launched program.
 */
interface ProgramConnection
{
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

    public function close(): void;
}
