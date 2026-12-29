<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\ClaimSignInRenewal\ClaimSignInRenewalCommand;
use Domain\Integrations\Commands\ReleaseSignInRenewal\ReleaseSignInRenewalCommand;
use Domain\Integrations\Tests\Support\SeedsServices;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReleaseSignInRenewalCommand::class)]
final class ReleaseSignInRenewalTest extends EngineTestCase
{
    use SeedsServices;

    public function test_a_renewal_given_free_can_be_taken_again(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());
        $reference = $account->secret_reference->get();
        $claim = new ClaimSignInRenewalCommand($account->id, $reference);

        $this->dispatch($claim);
        $this->dispatch(new ReleaseSignInRenewalCommand($account->id, 'another sign-in'));

        $this->assertFalse($this->dispatch($claim));

        $this->dispatch(new ReleaseSignInRenewalCommand($account->id, $reference));

        $this->assertTrue($this->dispatch($claim));
    }
}
