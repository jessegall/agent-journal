<?php

declare(strict_types=1);

namespace Tests\Fixtures\ServicesTouchNoRecords;

use Symfony\Component\Process\Process;

/**
 * A service that only runs a program outside the journal, which the rule allows.
 */
final readonly class PrinterService
{
    public function print(string $text): bool
    {
        $printer = new Process(['lpr', $text]);

        return $printer->run() === 0;
    }
}
