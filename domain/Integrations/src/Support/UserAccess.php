<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Container\Attributes\Scoped;

/**
 * Permits a user to open the key of an account they may use, never an agent.
 */
#[Scoped]
final readonly class UserAccess
{
    /**
     * The permit for the key of the account.
     *
     * @param  Actor  $user
     * @param  IntegrationAccount  $account
     * @return KeyPermit
     *
     * @throws IntegrationAccountRefused for anyone who is no user
     */
    public function permitFor(Actor $user, IntegrationAccount $account): KeyPermit
    {
        self::assertUser($user);

        return KeyPermit::of($account);
    }

    /**
     * The permit for an account that is the user's alone, not one they only look after for somebody else.
     *
     * @param  Actor  $user
     * @param  IntegrationAccount  $account
     * @return KeyPermit
     *
     * @throws IntegrationAccountRefused for an account of anyone else
     */
    public function permitToChoose(Actor $user, IntegrationAccount $account): KeyPermit
    {
        $account->assertUsedBy($user);

        return $this->permitFor($user, $account);
    }

    /**
     * The permit for a new key of the account, to try it at its service before the account keeps it.
     *
     * @param  Actor  $user
     * @param  IntegrationAccount  $account
     * @param  string  $reference  where the new key is sealed
     * @return KeyPermit
     *
     * @throws IntegrationAccountRefused for anyone who is no user
     */
    public function permitToTry(Actor $user, IntegrationAccount $account, string $reference): KeyPermit
    {
        self::assertUser($user);

        return KeyPermit::toTry($account, $reference);
    }

    /**
     * Refuses an agent, as every user may use every account.
     */
    private static function assertUser(Actor $actor): void
    {
        if (! self::isUser($actor)) {
            throw IntegrationAccountRefused::unavailable();
        }
    }

    /**
     * Whether the actor is a user of the journal.
     */
    private static function isUser(Actor $actor): bool
    {
        return new UserActorType()->includes($actor);
    }
}
