<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\JournalLinks\Commands\DropJoining\DropJoiningCommand;
use Domain\JournalLinks\Commands\StartJoining\StartJoiningCommand;
use Domain\JournalLinks\Dto\InviteLink;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DropJoiningCommand::class)]
final class DropJoiningTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_a_link_that_never_joined_goes_with_its_key(): void
    {
        $link = $this->joiningLink();

        $this->dispatch(new DropJoiningCommand($link->id));

        $this->assertSame(0, JournalLink::query()->count());
        $this->assertSame(0, $this->app->make(SecretStorage::class)->count());
    }

    public function test_a_link_that_joined_stays(): void
    {
        $link = $this->hostLink($this->actor());

        $this->dispatch(new DropJoiningCommand($link->id));

        $this->assertTrue($link->exists());
    }

    /**
     * A link of a user here that waits for the answer of the other journal.
     */
    private function joiningLink(): JournalLink
    {
        $this->fakeSecrets();
        $this->actor();
        $this->dispatch(new StartJoiningCommand(new InviteLink('journal.example', LinkSecret::make())));

        return JournalLink::query()->sole();
    }
}
