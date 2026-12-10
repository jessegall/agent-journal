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

    public function close(): void;
}
