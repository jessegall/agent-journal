<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\PresentProviders;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\UsedUpProviders;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Profiles\Data\DriverChoiceData;
use Domain\Profiles\Models\Profile;
use Illuminate\Container\Attributes\Scoped;

/**
 * What the agents of a profile run on now for the user who looks: the preferred driver, or else the first of the others
 * the user has that has usage left.
 */
#[Scoped]
final class ProfileRunsOn
{
    /**
     * The drivers of the user and those without usage, read once in a request.
     *
     * @var array<string, array{list<AccountProvider>, array<string, CarbonImmutable>}>
     */
    private array $read = [];

    public function __construct(
        private readonly PresentProviders $providers,
        private readonly UsedUpProviders $usedUp,
        private readonly CurrentActor $current,
    ) {}

    /**
     * The drivers the user has.
     *
     * @return list<AccountProvider>
     */
    public function providers(): array
    {
        return $this->readFor($this->current->actor()->actorId())[0];
    }

    /**
     * When each of them without usage has it again, by its key.
     *
     * @return array<string, CarbonImmutable>
     */
    public function usedUpUntil(): array
    {
        return $this->readFor($this->current->actor()->actorId())[1];
    }

    /**
     * The driver the profile's agents run on now; none when the user has no driver.
     *
     * @param  Profile  $profile
     * @return Option<AccountProvider>
     */
    public function driverOf(Profile $profile): Option
    {
        $usedUp = $this->usedUpUntil();

        $present = $this->providers();

        $preferred = array_values(array_filter(
            $present,
            static fn (AccountProvider $provider): bool => $provider->equals($profile->driver),
        ));

        $others = array_values(array_filter(
            $present,
            static fn (AccountProvider $provider): bool => ! $provider->equals($profile->driver),
        ));

        $inOrder = [...$preferred, ...$others];

        $free = array_find($inOrder, static fn (AccountProvider $provider): bool => ! isset($usedUp[$provider->key()]));

        return Option::fromValue($free ?? array_first($inOrder));
    }

    /**
     * The choice of the profile for the driver.
     */
    public function choiceOf(Profile $profile, AccountProvider $driver): DriverChoiceData
    {
        return array_find(
            $profile->choices,
            static fn (DriverChoiceData $choice): bool => $choice->driver === $driver->key(),
        );
    }

    /**
     * The drivers of the actor's user, and those without usage.
     *
     * @param  string  $actorId
     * @return array{list<AccountProvider>, array<string, CarbonImmutable>}
     */
    private function readFor(string $actorId): array
    {
        return $this->read[$actorId] ??= [$this->providers->forActor($actorId), $this->usedUp->until($actorId)];
    }
}
