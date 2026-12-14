<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Data\JournalDto;

/**
 * A job a domain has run by the clock, every given number of minutes.
 */
final class ScheduledJob extends JournalDto
{
    /**
     * @param  class-string  $job
     * @param  int  $minutes
     */
    public function __construct(
        public readonly string $job,
        public readonly int $minutes,
    ) {}
}
