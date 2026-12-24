<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request about one version of an integration.
 */
#[Scoped]
final class IntegrationVersionRequest extends IntegrationRequest
{
    /**
     * The number of the version the address names.
     */
    public function version(): int
    {
        return (int) $this->route('version');
    }
}
