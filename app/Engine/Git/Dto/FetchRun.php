<?php

declare(strict_types=1);

namespace App\Engine\Git\Dto;

use App\Engine\Data\JournalDto;
use Closure;

/**
 * A fetch that can be stopped from outside: the name its containers run under, and whether it still goes on.
 */
final class FetchRun extends JournalDto
{
    /**
     * @param  string  $containerName
     * @param  Closure(): bool  $goesOn
     */
    public function __construct(
        public readonly string $containerName,
        public readonly Closure $goesOn,
    ) {}
}
