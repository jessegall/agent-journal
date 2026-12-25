<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationToolData;
use Domain\Integrations\Dto\IntegrationItem;
use Domain\Integrations\Dto\IntegrationReadAccess;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Reads a list a service declares with an actor's own approved account, for a page and for an agent alike.
 */
final readonly class IntegrationListReader
{
    public function __construct(
        private IntegrationRegistry $services,
        private IntegrationSecretReader $credentials,
        private IntegrationClient $client,
        private WorkAccess $access,
    ) {}

    /**
     * The items of the service's list that hold the words, or all of them without words, read with the actor's
     * newest account that is ready; refused before any token is opened when the service or the list is not offered, or
     * the account is missing or not ready.
     *
     * @param  Actor  $actor
     * @param  string  $provider
     * @param  string  $key
     * @param  Option<string>  $words
     * @return list<IntegrationItem>
     */
    public function read(Actor $actor, string $provider, string $key, Option $words = new None()): array
    {
        $service = $this->services->find($provider)->getOrThrow(IntegrationAccountRefused::unavailable());
        $tool = $service->tool($key);
        $missing = IntegrationAccountRefused::missing($service->name);

        $accounts = IntegrationAccount::query()
            ->forActor($actor->actorId())
            ->forProvider($provider)
            ->newestNumberFirst()
            ->get();

        $ready = $accounts->first(static fn (IntegrationAccount $found): bool => $found->readiness()->is(
            IntegrationReadiness::Ready,
        ));

        $account = Option::fromValue($ready ?? $accounts->first())->getOrThrow($missing);

        $account->assertReadable();

        $access = IntegrationReadAccess::of($account, $this->access->permitNow($actor, $account));

        return $this->itemsOf($access, $tool, $words);
    }

    /**
     * The items of the list that hold the words, or all of them without words, read with the access an account gives.
     *
     * @param  IntegrationReadAccess  $access
     * @param  IntegrationToolData  $tool
     * @param  Option<string>  $words
     * @return list<IntegrationItem>
     */
    public function itemsOf(IntegrationReadAccess $access, IntegrationToolData $tool, Option $words = new None()): array
    {
        $token = $this->credentials->open($access->permit, $access->service->host);
        $items = $this->client->itemsOf($access->service, $tool, $token);

        foreach ($words as $held) {
            $items = array_filter($items, static fn (IntegrationItem $item): bool => $item->matches($held));
        }

        return array_values($items);
    }
}
