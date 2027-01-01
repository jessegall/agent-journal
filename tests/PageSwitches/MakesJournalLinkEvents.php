<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Domain\JournalLinks\Commands\ChangeLinkWork\ChangeLinkWorkCommand;
use Domain\JournalLinks\Commands\CloseTunnel\CloseTunnelCommand;
use Domain\JournalLinks\Commands\CreateGuestLink\CreateGuestLinkCommand;
use Domain\JournalLinks\Commands\CreateJournalInvite\CreateJournalInviteCommand;
use Domain\JournalLinks\Commands\LeaveJournalLink\LeaveJournalLinkCommand;
use Domain\JournalLinks\Commands\MarkLinkAway\MarkLinkAwayCommand;
use Domain\JournalLinks\Commands\SwitchTunnelService\SwitchTunnelServiceCommand;
use Domain\JournalLinks\Commands\WithdrawJournalInvite\WithdrawJournalInviteCommand;
use Domain\JournalLinks\Data\ChangeLinkWorkData;
use Domain\JournalLinks\Data\CreateJournalInviteData;
use Domain\JournalLinks\Dto\GuestRequested;
use Domain\JournalLinks\Tests\Support\SeedsGuestChats;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Domain\JournalLinks\Tests\Support\SeedsJournalTunnels;
use Generator;
use Illuminate\Support\Str;

/**
 * Makes what happens between this journal and others happen.
 */
trait MakesJournalLinkEvents
{
    use SeedsGuestChats;
    use SeedsJournalLinks;
    use SeedsJournalTunnels;

    /**
     * A guest joins and leaves the chat.
     *
     * @return Generator<int, string>
     */
    private function sharedChatEvents(PageEvent $event): Generator
    {
        $this->host = $this->viewer();
        $this->inboxId = $this->chatOf($event);
        $address = config('app.url');
        config(['app.url' => 'https://journal.example']);

        $request = new GuestRequested(60, false, hash('sha256', 'invite'), (string) Str::uuid());
        $this->asActor($this->host, fn () => $this->dispatch(new CreateGuestLinkCommand($this->inboxId, $request)));

        config(['app.url' => $address]);

        $this->take('join', self::SESSION);

        yield 'a guest joins';

        $this->take('leave', self::SESSION);

        yield 'a guest leaves';
    }

    /**
     * An invite that is made and withdrawn.
     *
     * @return Generator<int, string>
     */
    private function journalInviteEvents(): Generator
    {
        $address = config('app.url');

        // An invite needs an address another journal can reach.
        config(['app.url' => 'https://journal.example']);

        $data = CreateJournalInviteData::new('Website');
        $invite = $this->dispatch(new CreateJournalInviteCommand($data));

        yield 'an invite is made';

        $this->dispatch(new WithdrawJournalInviteCommand($invite->id));

        config(['app.url' => $address]);

        yield 'an invite is withdrawn';
    }

    /**
     * A chat another journal takes part in, which gets to work there, goes away and is left.
     *
     * @return Generator<int, string>
     */
    private function journalLinkEvents(): Generator
    {
        $link = $this->hostLink($this->viewer());

        yield 'another journal joins';

        $this->remoteMember($link);

        yield 'someone of the other journal takes part';

        $this->dispatch(new ChangeLinkWorkCommand($link->id, ChangeLinkWorkData::new(true)));

        yield 'the other journal may work';

        $this->dispatch(new MarkLinkAwayCommand($link->id));

        yield 'the other journal goes away';

        $this->dispatch(new LeaveJournalLinkCommand($link->id));

        yield 'the chat with another journal is left';
    }

    /**
     * A tunnel that is chosen, switched off and closed.
     *
     * @return Generator<int, string>
     */
    private function journalTunnelEvents(): Generator
    {
        $this->chosenTunnel('tunler');

        yield 'a tunnel is chosen';

        $this->dispatch(new SwitchTunnelServiceCommand('tunler', false));

        yield 'a tunnel service is switched off';

        $this->dispatch(new CloseTunnelCommand());

        yield 'the tunnel is closed';
    }
}
