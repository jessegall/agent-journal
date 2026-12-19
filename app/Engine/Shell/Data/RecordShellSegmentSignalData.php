<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\CommandData;
use App\Engine\Shell\Enums\ShellSegmentSignal;

/**
 * What the segment wrapper reported about a segment, and when the journal received it.
 */
final class RecordShellSegmentSignalData extends CommandData
{
    public function __construct(
        public readonly ShellSegmentSignal $signal,
        public readonly float $at,
        public readonly int $exitCode = 0,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(ShellSegmentSignal $signal, float $at, int $exitCode = 0): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
