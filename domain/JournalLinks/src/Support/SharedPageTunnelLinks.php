<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Sharing\SharedTunnelLinks;
use Domain\JournalLinks\Contracts\TunnelAddressDependent;
use Override;

/**
 * The public links to shared records that open through the tunnel.
 */
final readonly class SharedPageTunnelLinks implements TunnelAddressDependent
{
    public function __construct(private SharedTunnelLinks $links) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function end(): void
    {
        $this->links->end();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pause(): void
    {
        $this->links->pause();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function count(): int
    {
        return $this->links->count();
    }
}
