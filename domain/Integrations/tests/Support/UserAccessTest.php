<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\UserAccess;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UserAccess::class)]
final class UserAccessTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsIntegrations;

    public function test_a_user_gets_a_permit_for_an_own_account_and_nobody_else_does(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->actor();

        $user = $this->newActor();
        $account = IntegrationAccount::query()->findOrFail($this->connectedAccount($user)->id);
        $access = $this->app->make(UserAccess::class);

        $this->assertSame($account->id, $access->permitFor($user, $account)->accountId);

        foreach ([$this->newActor(), $this->agentActor()] as $other) {
            $this->assertRefused(static fn () => $access->permitFor($other, $account));
            $this->assertRefused(static fn () => $access->permitToTry($other, $account, 'a new key'));
            $this->assertRefused(static fn () => $access->permitForProject($other, $account, 'no project'));
        }
    }

    /**
     * Expects the work to be refused, as if there is no such account.
     *
     * @param  callable(): mixed  $work
     */
    private function assertRefused(callable $work): void
    {
        $this->assertThrows($work, IntegrationAccountRefused::class);
    }
}
