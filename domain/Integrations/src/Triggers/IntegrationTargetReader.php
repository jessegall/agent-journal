<?php

declare(strict_types=1);

namespace Domain\Integrations\Triggers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatOwnerAccountReader;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Reads the accounts a condition can point at, each once however many conditions name it.
 */
#[Scoped]
final class IntegrationTargetReader
{
    /**
     * The usable service of each account read so far, by the id of the account.
     *
     * @var array<string, Option<DescribedService>>
     */
    private array $services = [];

    /**
     * The accounts read so far that an actor may choose, by the id of the actor.
     *
     * @var array<string, Collection<int, DescribedService>>
     */
    private array $choosable = [];

    public function __construct(private readonly ChatOwnerAccountReader $chats) {}

    /**
     * The service of the account; none when it is gone, waits for its token or its sign-in was refused.
     *
     * @param  string  $accountId
     * @return Option<DescribedService>
     */
    public function serviceOf(string $accountId): Option
    {
        return $this->services[$accountId] ??= self::usableOf($accountId);
    }

    /**
     * The accounts the actor may choose, with their services: a user's those they may see, an agent's those it may use.
     *
     * @param  Actor  $actor
     * @return Collection<int, DescribedService>
     */
    public function choosableBy(Actor $actor): Collection
    {
        return $this->choosable[$actor->actorId()] ??= $this->readChoosableBy($actor);
    }

    /**
     * Whether the actor may choose the account.
     */
    public function isChoosableBy(Actor $actor, string $accountId): bool
    {
        return $this->choosableBy($actor)
            ->contains(static fn (DescribedService $service): bool => $service->account_id === $accountId);
    }

    /**
     * Reads the accounts the actor may choose, and keeps each service for the conditions that name it.
     *
     * @param  Actor  $actor
     * @return Collection<int, DescribedService>
     */
    private function readChoosableBy(Actor $actor): Collection
    {
        $accounts = new UserActorType()->includes($actor)
            ? IntegrationAccount::query()->visibleTo($actor)->loadingDescribedService()->inParts()->collect()
            : $this->chats->readableNowBy($actor);

        $services = $accounts
            ->toBase()
            ->filter(self::isUsable(...))
            ->map(static fn (IntegrationAccount $account): DescribedService => $account->describedService
                ->setRelation('account', $account))
            ->values();

        foreach ($services as $service) {
            $this->services[$service->account_id] = new Some($service);
        }

        return $services;
    }

    /**
     * The service and login of the account, as a user recognises each account.
     */
    public static function nameOf(IntegrationAccount $account): string
    {
        return $account->login
            ->orElse($account->name)
            ->filter(filled(...))
            ->map(static fn (string $told): string => "{$account->service_name} · {$told}")
            ->getOrElse($account->service_name);
    }

    /**
     * Whether calls can go through the account now.
     */
    private static function isUsable(IntegrationAccount $account): bool
    {
        return $account->status->is(IntegrationAccountStatus::Connected)
            && $account->sign_in_refused_at->isEmpty()
            && $account->describedService !== null;
    }

    /**
     * The service of the account while it is usable.
     *
     * @param  string  $accountId
     * @return Option<DescribedService>
     */
    private static function usableOf(string $accountId): Option
    {
        $account = IntegrationAccount::query()->loadingDescribedService()->whereKey($accountId)->option();

        return $account
            ->filter(static fn (IntegrationAccount $found): bool => self::isUsable($found))
            ->map(static fn (IntegrationAccount $found): DescribedService => $found->describedService
                ->setRelation('account', $found));
    }
}
