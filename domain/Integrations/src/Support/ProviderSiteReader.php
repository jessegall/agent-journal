<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Http\Pages\Contracts\ProviderSiteSource;

/**
 * Reads the site of each provider the enabled domains draw with a brand icon.
 */
final readonly class ProviderSiteReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The host behind each brand icon, by the icon's value.
     *
     * @return array<string, string>
     */
    public function read(): array
    {
        $sites = [];

        foreach ($this->journal->extensions()->implementing(ProviderSiteSource::class)->make() as $source) {
            $sites = [...$sites, ...$source->sites()];
        }

        return $sites;
    }
}
