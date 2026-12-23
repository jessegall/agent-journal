<?php

declare(strict_types=1);

namespace App\Engine\Shell\Signals\Dto;

use App\Engine\Data\JournalDto;

/**
 * The report of a shell line that came in over the signals Redis: its JSON, and the token it was sent with.
 */
final class ReceivedReport extends JournalDto
{
    public function __construct(
        public readonly string $token,
        public readonly string $report,
    ) {}
}
