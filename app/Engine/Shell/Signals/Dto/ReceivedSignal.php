<?php

declare(strict_types=1);

namespace App\Engine\Shell\Signals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Enums\ShellSegmentSignal;

/**
 * A signal a command added to the signals Redis: which segment started or stopped, by whose token, and when.
 */
final class ReceivedSignal extends JournalDto
{
    public function __construct(
        public readonly string $segment,
        public readonly string $token,
        public readonly ShellSegmentSignal $signal,
        public readonly int $exitCode,
        public readonly float $at,
    ) {}
}
