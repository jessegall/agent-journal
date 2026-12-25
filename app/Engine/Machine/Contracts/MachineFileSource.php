<?php

declare(strict_types=1);

namespace App\Engine\Machine\Contracts;

/**
 * Brings the files of a domain or a driver that the journal command runs on a machine.
 */
interface MachineFileSource
{
    /**
     * The folder whose files a machine holds under the same path, in full.
     */
    public function terminalFolder(): string;

    /**
     * The files that stand elsewhere: the path of each in full, by its path on a machine.
     *
     * @return array<string, string>
     */
    public function sharedTerminalFiles(): array;
}
