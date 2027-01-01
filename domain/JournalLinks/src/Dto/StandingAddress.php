<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonInterface;

/**
 * The public address the journal can be reached at now.
 */
final class StandingAddress extends JournalDto
{
    /**
     * @param  string  $host
     * @param  bool  $isTunnel  whether a tunnel serves it
     * @param  Option<CarbonInterface>  $seenAt  when the tunnel was last seen; none for the journal's own domain
     */
    public function __construct(
        public readonly string $host,
        public readonly bool $isTunnel,
        public readonly Option $seenAt = new None(),
    ) {}
}
