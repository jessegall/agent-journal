<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\JournalLinks\Commands\EndJournalLink\EndJournalLinkCommand;
use Domain\JournalLinks\Commands\FinishJoining\FinishJoiningCommand;
use Domain\JournalLinks\Commands\LeaveJournalLink\LeaveJournalLinkCommand;
use Domain\JournalLinks\Commands\StartJoining\StartJoiningCommand;
use Domain\JournalLinks\Data\Contract\AcceptAnswerData;
use Domain\JournalLinks\Data\Contract\JournalNameData;
use Domain\JournalLinks\Data\Contract\MemberData;
use Domain\JournalLinks\Dto\InviteLink;
use Domain\JournalLinks\Enums\JournalLinkState;
use Domain\JournalLinks\Enums\LinkEnding;
use Domain\JournalLinks\Jobs\ExchangeWithHost;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkSecret;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(EndJournalLinkCommand::class)]
final class EndJournalLinkTest extends EngineTestCase
{
    public function test_the_end_takes_the_key_along_and_keeps_who_left_first(): void
    {
        $link = $this->joinedLink();

        Queue::fake([ExchangeWithHost::class]);

        $this->dispatch(new LeaveJournalLinkCommand($link->id));
        $this->dispatch(new EndJournalLinkCommand($link->id, LinkEnding::There));

        $link->refresh();

        $this->assertSame(JournalLinkState::Ended, $link->state);
        $this->assertSame(LinkEnding::Here, $link->ending->get());
        $this->assertTrue($link->key_reference->isEmpty());
        $this->assertSame(0, $this->app->make(SecretStorage::class)->count());
    }

    /**
     * A link of a user here with the other journal, whose key stands here.
     */
    private function joinedLink(): JournalLink
    {
        $this->fakeSecrets();
        $this->actor();
        $this->dispatch(new StartJoiningCommand(new InviteLink('journal.example', LinkSecret::make())));

        $link = JournalLink::query()->sole();
        $members = [new MemberData('01MAHFKM28G9R3SVPBA2RK6HR3', 'Grace')];
        $answer = new AcceptAnswerData('01MAHFKM28G9R3SVPBA2RK6HR9', new JournalNameData('Journal of Grace'), $members);

        $this->dispatch(new FinishJoiningCommand($link->id, $answer));

        return $link;
    }
}
