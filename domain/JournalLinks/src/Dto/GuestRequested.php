<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a user chose for a guest link, with the digest of the secret their browser made.
 */
final readonly class GuestRequested
{
    /**
     * @param  int  $minutes
     * @param  bool  $withEarlier
     * @param  string  $inviteDigest
     * @param  string  $operationId
     * @param  Option<string>  $replacesLinkId
     */
    public function __construct(
        public int $minutes,
        public bool $withEarlier,
        public string $inviteDigest,
        public string $operationId,
        public Option $replacesLinkId = new None(),
    ) {}
}
