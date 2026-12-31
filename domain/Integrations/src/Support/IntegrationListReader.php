<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\IntegrationToolData;
use Domain\Integrations\Data\ListedRepositoryData;
use Domain\Integrations\Dto\IntegrationItem;
use Domain\Integrations\Dto\IntegrationReadAccess;
use Domain\Integrations\Enums\IntegrationListType;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use SensitiveParameter;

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
        private ChatOwnerAccountReader $accounts,
        private GithubClient $github,
    ) {}

    /**
     * The items of the service's list that hold the words, or all of them without words, read with the
     * newest account that is ready of those the actor may use; refused before any token is opened when the service or the list is not offered, or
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
        $accounts = $this->accounts->readableNowBy($actor)->where('provider', $provider);

        $ready = $accounts->first(static fn (IntegrationAccount $found): bool => $found->readiness()->is(
            IntegrationReadiness::Ready,
        ));

        $account = Option::fromValue($ready ?? $accounts->first())
            ->getOrCall(fn (): IntegrationAccount => throw $this->accounts->whyMissing($actor, $provider, $service->name));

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

        $items = $this->itemsFrom($access, $tool, $token);

        foreach ($words as $held) {
            $items = array_filter($items, static fn (IntegrationItem $item): bool => $item->matches($held));
        }

        return array_values($items);
    }

    /**
     * The items the token may read through the declared list or its limited repository list.
     *
     * @param  IntegrationReadAccess  $access
     * @param  IntegrationToolData  $tool
     * @param  string  $token
     * @return list<IntegrationItem>
     */
    private function itemsFrom(
        IntegrationReadAccess $access,
        IntegrationToolData $tool,
        #[SensitiveParameter] string $token,
    ): array {
        if ($this->isLimitedRepositoryList($access, $tool, $token)) {
            return $this->givenItemsOf($token);
        }

        return $this->client->itemsOf($access->service, $tool, $token);
    }

    /**
     * Whether the list is GitHub's repositories and the token is limited, so the declared read would show too much.
     */
    private function isLimitedRepositoryList(
        IntegrationReadAccess $access,
        IntegrationToolData $tool,
        #[SensitiveParameter] string $token,
    ): bool {
        return $access->service->key === IntegrationManifestData::GITHUB
            && $tool->type === IntegrationListType::Repositories
            && $this->github->isLimited($token);
    }

    /**
     * The first repositories a limited token was given, as items of a list.
     *
     * @param  string  $token
     * @return list<IntegrationItem>
     */
    private function givenItemsOf(#[SensitiveParameter] string $token): array
    {
        $given = $this->github->repositoriesOf($token);
        $first = array_slice($given, 0, IntegrationClient::ITEM_LIMIT);

        return array_map(self::itemOf(...), $first);
    }

    /**
     * A listed repository by its name and the time it was updated.
     *
     * @param  ListedRepositoryData  $listed
     * @return IntegrationItem
     */
    private static function itemOf(ListedRepositoryData $listed): IntegrationItem
    {
        return new IntegrationItem($listed->fullName, $listed->updatedAt);
    }
}
