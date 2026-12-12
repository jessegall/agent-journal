<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\MapOutputName;

/**
 * The body of an exec start request: attached, the response carries the command's output; detached, Docker runs it on
 * its own. Neither gives the command a terminal.
 */
final class ExecStartConfigData extends JournalData
{
    private function __construct(
        #[MapOutputName('Detach')]
        public readonly bool $isDetached,
        #[MapOutputName('Tty')]
        public readonly bool $hasTerminal = false,
    ) {}

    /**
     * The start of a run whose output is read.
     */
    public static function attached(): self
    {
        return new self(false);
    }

    /**
     * The start of a run that goes on without its output being read.
     */
    public static function detached(): self
    {
        return new self(true);
    }
}
