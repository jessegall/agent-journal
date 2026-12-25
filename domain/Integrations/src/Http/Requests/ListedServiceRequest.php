<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Someone looks at a service that comes with the journal.
 */
#[Scoped]
final class ListedServiceRequest extends IntegrationRequest
{
    /**
     * The route value that holds the key of the service.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'service';
    }
}
