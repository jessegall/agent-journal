<?php

declare(strict_types=1);

namespace Domain\Integrations\Contracts;

use App\Engine\Domains\ById;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\Paginated;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\ServiceFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * The connected services as other domains use them.
 */
#[Scoped]
#[Bind(Integrations\IntegrationsApi::class)]
interface IntegrationsApi extends DomainApi
{
    /**
     * Sets which services the agent may use and how: nothing that is not on the list, and never more than its chats
     * allow. Without a list it uses what its chats allow. Only its user or an agent above it may set it.
     *
     * @param  string  $agentId
     * @param  Option<array<string, ChatAccountAccess>>  $accesses  by the id of the service
     * @return void
     */
    public function limitAgent(string $agentId, Option $accesses = new None()): void;

    /**
     * The services users connected that fit the filters, in the format given.
     *
     * @template TResult of Collection<string, mixed>|LengthAwarePaginator<int, mixed>|array<array-key, string>
     *
     * @param  ServiceFilters  $filters
     * @param  ResultFormat<TResult>  $format
     * @return ($format is ById ? Collection<string, covariant ServiceContract> : ($format is Paginated ? LengthAwarePaginator<int, covariant ServiceContract> : TResult))
     */
    public function findServices(
        ServiceFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array;
}
