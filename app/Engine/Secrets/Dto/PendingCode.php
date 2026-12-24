<?php

declare(strict_types=1);

namespace App\Engine\Secrets\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Carbon\CarbonInterface;

/**
 * The one-time code a record gave out: the digest it keeps of it and when it ends. A code is open while it has its
 * digest and has not ended, and only an open code is shown, found or used.
 */
final class PendingCode extends JournalDto
{
    /**
     * @param  Option<string>  $digest
     * @param  CarbonInterface  $expiresAt
     */
    public function __construct(
        public readonly Option $digest,
        public readonly CarbonInterface $expiresAt,
    ) {}

    /**
     * Whether the code may still be shown and used.
     */
    public function isOpen(): bool
    {
        return $this->digest->isDefined() && $this->expiresAt->isFuture();
    }

    /**
     * Whether the code is open and is this code.
     */
    public function accepts(string $code): bool
    {
        $isCode = $this->digest->filter(
            static fn (string $digest): bool => hash_equals($digest, hash('sha256', $code)),
        );

        return $this->expiresAt->isFuture() && $isCode->isDefined();
    }
}
