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

    public function test_every_user_gets_a_permit_for_an_account_and_no_agent_does(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->actor();

        $user = $this->newActor();
        $account = IntegrationAccount::query()->findOrFail($this->connectedAccount($user)->id);
        $access = $this->app->make(UserAccess::class);
        $agent = $this->agentActor();

        foreach ([$user, $this->newActor()] as $other) {
            $this->assertSame($account->id, $access->permitFor($other, $account)->accountId);
        }

        $this->assertRefused(static fn () => $access->permitFor($agent, $account));
        $this->assertRefused(static fn () => $access->permitToTry($agent, $account, 'a new key'));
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
