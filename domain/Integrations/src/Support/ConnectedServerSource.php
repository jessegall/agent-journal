<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Sessions\Contracts\GitServerSource;
use Domain\Integrations\Models\IntegrationAccount;
use Override;

/**
 * The Git servers somebody connected an account of, beside GitHub.
 */
final readonly class ConnectedServerSource implements GitServerSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function servers(): array
    {
        return IntegrationAccount::query()->ofGitServers()->orderBy('server')->distinct()->pluck('server')
            ->map(strval(...))
            ->values()
            ->all();
    }
}
