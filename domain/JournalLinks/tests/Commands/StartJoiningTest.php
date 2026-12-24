<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\JournalLinks\Commands\StartJoining\StartJoiningCommand;
use Domain\JournalLinks\Dto\InviteLink;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(StartJoiningCommand::class)]
final class StartJoiningTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_the_same_invite_link_twice_starts_one_link_with_one_key(): void
    {
        $this->fakeSecrets();

        $this->actor();

        $invite = new InviteLink('journal.example', LinkSecret::make());

        $this->dispatch(new StartJoiningCommand($invite));
        $this->dispatch(new StartJoiningCommand($invite));

        $link = JournalLink::query()->sole();

        $this->assertSame(JournalLinkStatus::Joining, $link->state);
        $this->assertSame('https://journal.example', $link->address->get());
        $this->assertTrue($link->inbox_id->isEmpty());
        $this->assertSame(1, $this->app->make(SecretStorage::class)->count());
    }
}
