<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

use App\Engine\Shell\Parsing\Dto\CommandSegment;

/**
 * Writes a segment's shape: its program, then each argument as itself when it is an option or a plain word, and as
 * its type (path, text, number, dynamic) otherwise. Segments of the same shape take the same actions.
 */
interface SegmentShape
{
    /**
     * The shape of the first segment of a command, its program as written; the command itself when it runs no
     * program the line writes out.
     */
    public function ofCommand(string $command): string;

    /**
     * The shape of the segment run by this program.
     */
    public function of(CommandSegment $segment, string $program): string;
}
