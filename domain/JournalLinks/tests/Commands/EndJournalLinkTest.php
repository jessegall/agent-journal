<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\JournalLinks\Commands\EndJournalLink\EndJournalLinkCommand;
use Domain\JournalLinks\Commands\LeaveJournalLink\LeaveJournalLinkCommand;
use Domain\JournalLinks\Commands\StartJoining\StartJoiningCommand;
use Domain\JournalLinks\Dto\InviteLink;
use Domain\JournalLinks\Enums\JournalLinkState;
use Domain\JournalLinks\Enums\LinkEnding;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(EndJournalLinkCommand::class)]
final class EndJournalLinkTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_the_end_takes_the_key_along_and_keeps_who_left_first(): void
    {
        $link = $this->joiningLink();

        $this->dispatch(new LeaveJournalLinkCommand($link->id));
        $this->dispatch(new EndJournalLinkCommand($link->id, LinkEnding::There));

        $link->refresh();

        $this->assertSame(JournalLinkState::Ended, $link->state);
        $this->assertSame(LinkEnding::Here, $link->ending->get());
        $this->assertTrue($link->key_reference->isEmpty());
        $this->assertSame(0, $this->app->make(SecretStorage::class)->count());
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
