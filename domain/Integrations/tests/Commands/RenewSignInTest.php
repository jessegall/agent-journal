<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\RenewSignIn\RenewSignInCommand;
use Domain\Integrations\Data\RenewSignInData;
use Domain\Integrations\Tests\Support\SeedsServices;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;
use Throwable;

#[CommandTest(RenewSignInCommand::class)]
final class RenewSignInTest extends EngineTestCase
{
    use SeedsServices;

    public function test_the_renewed_sign_in_takes_the_position_of_the_one_it_came_from_only(): void
    {
        $secrets = $this->fakeSecrets();
        $account = $this->weatherAccount($this->actor());
        $first = $account->secret_reference->get();
        $second = $secrets->seal('{}', $account->secretOwner());

        $this->dispatch(new RenewSignInCommand($account->id, RenewSignInData::new($first, $second)));

        $this->assertSame($second, $account->fresh()->secret_reference->get());
        $this->assertFalse($secrets->holds($first));

        $late = $secrets->seal('{}', $account->secretOwner());

        $this->assertThrows(
            fn () => $this->dispatch(new RenewSignInCommand($account->id, RenewSignInData::new($first, $late))),
            Throwable::class,
        );

        $this->assertSame($second, $account->fresh()->secret_reference->get());
    }
}
