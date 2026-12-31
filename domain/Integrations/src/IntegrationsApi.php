<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ById;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Commands\LimitAgent\LimitAgentCommand;
use Domain\Integrations\Dto\ConnectedServiceRecord;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Override;

/**
 * The reads and writes of the connected services for other domains.
 */
final readonly class IntegrationsApi implements Contracts\IntegrationsApi
{
    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function limitAgent(string $agentId, Option $accesses = new None()): void
    {
        $this->commands->dispatch(new LimitAgentCommand($agentId, $accesses));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findServices(
        ServiceFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array {
        return $format->read($filters, IntegrationAccount::query(), ConnectedServiceRecord::of(...));
    }
}
