<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a taken one-time code opens: the playing file, the journal that may show it, and for the door's page
 * the one-time code of its frame.
 */
final readonly class PlayEntry
{
    /**
     * @param  string  $playingId
     * @param  string  $journalOrigin  the one origin the code was asked from
     * @param  Option<string>  $frameTicket
     */
    public function __construct(
        public string $playingId,
        public string $journalOrigin,
        public Option $frameTicket = new None(),
    ) {}
}
