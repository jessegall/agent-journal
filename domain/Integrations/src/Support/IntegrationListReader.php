<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationItemData;
use Domain\Integrations\Data\IntegrationToolData;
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
    ) {}

    /**
     * The items of the service's list that hold the words, or all of them without words, read with the actor's own
     * account; refused before any token is opened when the service or the list is not offered or the account is missing
     * or not ready.
     *
     * @param  Actor  $actor
     * @param  string  $provider
     * @param  string  $key
     * @param  Option<string>  $words
     * @return list<IntegrationItemData>
     */
    public function read(Actor $actor, string $provider, string $key, Option $words = new None()): array
    {
        $service = $this->services->find($provider)->getOrThrow(IntegrationAccountRefused::unavailable());
        $tool = $service->tool($key);
        $missing = IntegrationAccountRefused::missing($service->name);

        $account = IntegrationAccount::query()->forActor($actor->getKey())->forProvider($provider)->option()
            ->getOrThrow($missing);

        return $this->itemsOf($account, $tool, $words);
    }

    /**
     * The items of the account's list that hold the words, or all of them without words; refused unless the account's
     * reads are approved.
     *
     * @param  IntegrationAccount  $account
     * @param  IntegrationToolData  $tool
     * @param  Option<string>  $words
     * @return list<IntegrationItemData>
     */
    public function itemsOf(IntegrationAccount $account, IntegrationToolData $tool, Option $words = new None()): array
    {
        $reference = $account->readReference();
        $token = $this->credentials->open($reference, $account->secretOwner());
        $items = $this->client->itemsOf($account->service(), $tool, $token);

        foreach ($words as $held) {
            $items = array_filter($items, static fn (IntegrationItemData $item): bool => $item->matches($held));
        }

        return array_values($items);
    }
}
