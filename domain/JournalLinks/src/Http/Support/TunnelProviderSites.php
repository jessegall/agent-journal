<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Support;

use App\Enums\Icon;
use App\Http\Pages\Contracts\ProviderSiteSource;
use Override;

/**
 * The sites of the providers of tunnels that have one.
 */
final readonly class TunnelProviderSites implements ProviderSiteSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sites(): array
    {
        return [Icon::Ngrok->value => 'ngrok.com'];
    }
}
