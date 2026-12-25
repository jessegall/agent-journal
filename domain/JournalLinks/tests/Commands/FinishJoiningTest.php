<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Commands\FinishJoining\FinishJoiningCommand;
use Domain\JournalLinks\Commands\StartJoining\StartJoiningCommand;
use Domain\JournalLinks\Data\Contract\AcceptResponseData;
use Domain\JournalLinks\Data\Contract\JournalNameData;
use Domain\JournalLinks\Data\Contract\MemberData;
use Domain\JournalLinks\Dto\InviteLink;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(FinishJoiningCommand::class)]
final class FinishJoiningTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_the_response_opens_one_chat_with_who_takes_part_there(): void
    {
        $link = $this->joiningLink();

        $response = new AcceptResponseData(
            '01MAHFKM28G9R3SVPBA2RK6HR9',
            JournalNameData::from(['name' => 'Journal of Grace']),
            [new MemberData('01MAHFKM28G9R3SVPBA2RK6HR3', 'Grace')],
            'Website',
            knows: ['message.written', 'screen.shared'],
        );

        $this->dispatch(new FinishJoiningCommand($link->id, $response));

        $inboxId = $link->refresh()->inbox_id->get();

        $this->dispatch(new FinishJoiningCommand($link->id, $response));

        $this->assertSame(JournalLinkStatus::Active, $link->refresh()->state);
        $this->assertSame($inboxId, $link->inbox_id->get());
        $this->assertSame('Website', $this->domain(InboxesApi::class)->findOrFailById($inboxId)->label);
        $this->assertSame('Journal of Grace', $link->journal_name);
        $this->assertSame(['message.written', 'screen.shared'], $link->known_types);
        $this->assertSame(['Grace'], $link->members()->pluck('name')->all());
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
