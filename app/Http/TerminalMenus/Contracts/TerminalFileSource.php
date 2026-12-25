<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Contracts;

/**
 * Brings the files of a domain that the journal command runs on a computer.
 */
interface TerminalFileSource
{
    /**
     * The folder whose files a computer holds under the same path, in full.
     */
    public function terminalFolder(): string;

    /**
     * The files that stand elsewhere in the domain: the path of each in full, by its path on a computer.
     *
     * @return array<string, string>
     */
    public function sharedTerminalFiles(): array;
}
