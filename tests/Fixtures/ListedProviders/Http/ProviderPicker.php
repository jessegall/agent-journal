<?php

declare(strict_types=1);

namespace Tests\Fixtures\ListedProviders\Http;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\PresentProviders;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;

/**
 * A page that lists every driver, beside one that lists those its actor has.
 */
final readonly class ProviderPicker
{
    public function __construct(private AccountProviderRegistry $providers, private PresentProviders $present) {}

    /**
     * Every driver there is.
     *
     * @return list<AccountProvider>
     */
    public function every(): array
    {
        return $this->providers->all();
    }

    /**
     * The drivers the actor has.
     *
     * @param  string  $actorId
     * @return list<AccountProvider>
     */
    public function ofActor(string $actorId): array
    {
        return $this->present->forActor($actorId);
    }
}
