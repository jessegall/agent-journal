<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use Domain\JournalLinks\Commands\AcceptJournalInvite\AcceptJournalInviteCommand;
use Domain\JournalLinks\Data\Contract\AcceptRequestData;
use Domain\JournalLinks\Data\Contract\JournalNameData;
use Domain\JournalLinks\Data\Contract\MemberData;
use Domain\JournalLinks\Exceptions\JournalLinkRefused;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(AcceptJournalInviteCommand::class)]
final class AcceptJournalInviteTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_an_invite_opens_one_link_for_the_journal_with_the_key(): void
    {
        $code = LinkSecret::make();
        $request = $this->requestWith($code, LinkSecret::make());
        $invite = $this->invite($this->actor(), $code);

        $this->dispatch(new AcceptJournalInviteCommand($invite->id, $request));
        $this->dispatch(new AcceptJournalInviteCommand($invite->id, $request));

        $this->assertSame(['Grace'], JournalLink::query()->sole()->members()->pluck('name')->all());

        $this->assertThrows(
            fn () => $this->dispatch(
                new AcceptJournalInviteCommand($invite->id, $this->requestWith($code, LinkSecret::make())),
            ),
            JournalLinkRefused::class,
        );
        $this->assertSame(1, JournalLink::query()->count());
    }

    /**
     * What a journal sends that joins with the code and proves itself with the key later.
     */
    private function requestWith(string $code, string $key): AcceptRequestData
    {
        $members = [new MemberData('01MAHFKM28G9R3SVPBA2RK6HR3', 'Grace')];

        return new AcceptRequestData($code, $key, JournalNameData::from(['name' => 'Journal of Grace']), $members);
    }
}
