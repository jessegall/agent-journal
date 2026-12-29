<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\ClaimSignInRenewal\ClaimSignInRenewalCommand;
use Domain\Integrations\Tests\Support\SeedsServices;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ClaimSignInRenewalCommand::class)]
final class ClaimSignInRenewalTest extends EngineTestCase
{
    use SeedsServices;

    public function test_one_caller_at_a_time_holds_the_renewal_of_the_sign_in_the_account_has(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());
        $claim = new ClaimSignInRenewalCommand($account->id, $account->secret_reference->get());

        $this->assertTrue($this->dispatch($claim));
        $this->assertFalse($this->dispatch($claim));
        $this->assertFalse($this->dispatch(new ClaimSignInRenewalCommand($account->id, 'another sign-in')));

        $this->travel(31)->seconds();

        $this->assertTrue($this->dispatch($claim));
    }
}
