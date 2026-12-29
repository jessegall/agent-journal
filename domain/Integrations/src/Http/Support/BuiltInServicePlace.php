<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Http\Pages\Contracts\ListedServicePlace;
use Override;

/**
 * The pages among the integrations of the services other domains keep.
 */
final readonly class BuiltInServicePlace implements ListedServicePlace
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pageOf(string $key): string
    {
        return route('integrations.services.show', $key);
    }
}
