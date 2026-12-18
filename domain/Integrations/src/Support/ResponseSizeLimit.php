<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use Domain\Integrations\Exceptions\ResponseTooLarge;

/**
 * Stops a download once a service's answer grows past its limit, and says afterwards whether it did.
 */
final class ResponseSizeLimit
{
    private bool $isExceeded = false;

    public function __construct(public readonly int $bytes) {}

    /**
     * Stops the download once more bytes than the limit came in.
     */
    public function __invoke(int $downloadTotal, int $downloaded): void
    {
        if ($downloaded > $this->bytes || $downloadTotal > $this->bytes) {
            $this->isExceeded = true;

            throw new ResponseTooLarge();
        }
    }

    /**
     * Whether the answer grew past the limit.
     */
    public function wasExceeded(): bool
    {
        return $this->isExceeded;
    }
}
