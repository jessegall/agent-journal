<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Options\Option;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Policies\IntegrationAccountPolicy;
use Illuminate\Container\Attributes\Scoped;

/**
 * Permits a user to open the key of an account they may use, never an agent.
 */
#[Scoped]
final readonly class UserAccess
{
    public function __construct(private IntegrationAccountPolicy $policy) {}

    /**
     * The permit for the key of the account.
     *
     * @param  Actor  $user
     * @param  IntegrationAccount  $account
     * @return KeyPermit
     *
     * @throws IntegrationAccountRefused for anyone who may not use the account
     */
    public function permitFor(Actor $user, IntegrationAccount $account): KeyPermit
    {
        $this->assertUsableBy($user, $account);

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
     * @throws IntegrationAccountRefused for anyone who may not use the account
     */
    public function permitToTry(Actor $user, IntegrationAccount $account, string $reference): KeyPermit
    {
        $this->assertUsableBy($user, $account);

        return KeyPermit::toTry($account, $reference);
    }

    /**
     * The permit for work on the project, for which its own GitHub account may be used by everybody who works on it.
     *
     * @param  Actor  $user
     * @param  IntegrationAccount  $account
     * @param  string  $projectId
     * @return KeyPermit
     *
     * @throws IntegrationAccountRefused for an account that is neither of the user nor of the project
     */
    public function permitForProject(Actor $user, IntegrationAccount $account, string $projectId): KeyPermit
    {
        $isOfProject = ProjectGithubAccount::query()->forProject($projectId)->option()
            ->flatMap(static fn (ProjectGithubAccount $chosen): Option => $chosen->findAccount())
            ->filter(static fn (IntegrationAccount $found): bool => $found->is($account))
            ->isDefined();

        if (! $isOfProject || ! self::isUser($user)) {
            $this->assertUsableBy($user, $account);
        }

        return KeyPermit::of($account);
    }

    /**
     * Refuses an agent, and a user who may not use the account.
     */
    private function assertUsableBy(Actor $user, IntegrationAccount $account): void
    {
        if (! self::isUser($user) || ! $this->policy->view($user, $account)) {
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
