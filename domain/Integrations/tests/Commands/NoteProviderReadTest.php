<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\NoteProviderRead\NoteProviderReadCommand;
use Domain\Integrations\Events\ProviderReadFinished;
use Domain\Integrations\Tests\Support\SeedsServices;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteProviderReadCommand::class)]
final class NoteProviderReadTest extends EngineTestCase
{
    use SeedsServices;

    public function test_an_ended_read_is_announced_for_its_account(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());

        $this->recordEvents();

        $this->dispatch(new NoteProviderReadCommand($account->id));

        $this->assertRaised(
            ProviderReadFinished::class,
            static fn (ProviderReadFinished $ended): bool => $ended->accountId === $account->id,
        );
    }
}
