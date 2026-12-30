<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Enums\Icon;
use App\Http\Pages\Contracts\ProviderSiteSource;
use Override;

/**
 * The sites of the providers the integrations of the journal connect.
 */
final readonly class BuiltInProviderSites implements ProviderSiteSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sites(): array
    {
        return [
            Icon::Github->value => 'github.com',
            Icon::Gitlab->value => 'gitlab.com',
            Icon::Sentry->value => 'sentry.io',
        ];
    }
}
