<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a link keeps about the one who claims it: the session, the guest, and where its reading starts.
 */
final class GuestVisitData extends JournalData
{
    /**
     * @param  string  $sessionDigest
     * @param  string  $guestActorId
     * @param  int  $afterNumber
     * @param  int  $joinedNumber  the newest message of the chat at the join
     * @param  Option<string>  $agentName
     */
    public function __construct(
        public readonly string $sessionDigest,
        public readonly string $guestActorId,
        public readonly int $afterNumber,
        public readonly int $joinedNumber,
        public readonly Option $agentName = new None(),
    ) {}
}
