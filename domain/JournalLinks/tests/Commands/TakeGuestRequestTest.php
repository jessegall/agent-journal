<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\InboxFilters;
use Domain\JournalLinks\Commands\TakeGuestRequest\TakeGuestRequestCommand;
use Domain\JournalLinks\Models\Guest;
use Domain\JournalLinks\Models\GuestLine;
use Domain\JournalLinks\Tests\Support\SeedsGuestChats;
use Domain\Notifications\Contracts\NotificationsApi;
use Domain\Notifications\NotificationsDomain;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TakeGuestRequestCommand::class)]
#[RequiresOptionalDomain(NotificationsDomain::class)]
final class TakeGuestRequestTest extends EngineTestCase
{
    use SeedsGuestChats;

    public function test_a_join_lets_the_guest_read_what_comes_next_and_notifies_the_inviter_once(): void
    {
        $this->mock(NotificationsApi::class)->shouldReceive('create')->once();
        $this->startGuestChat();
        $this->inviteGuest();
        $this->typed('Said before the join.');

        $this->take('join', 'first');
        $this->take('join', 'second');

        $link = DB::table('journal_guest_links')->sole();
        $this->assertSame([hash('sha256', 'first'), 1, null], [
            $link->session_digest, $link->after_number, $link->invite_digest,
        ]);
        $this->assertSame(['joined', 'refused'], $this->states());
        $this->assertEquals(new Some(InboxAccess::Read), $this->accessOf(Guest::query()->sole()->actor_id));
    }

    public function test_a_guest_who_reads_earlier_messages_gets_their_lines(): void
    {
        $this->mock(NotificationsApi::class)->shouldReceive('create');
        $this->startGuestChat();
        $this->typed('Said before the link was made.');
        $this->inviteGuest(withEarlier: true);

        $this->take('join', 'first');

        $this->assertSame(['Said before the link was made.'], GuestLine::query()->pluck('body')->all());
    }

    public function test_a_guest_who_leaves_is_no_member_any_more(): void
    {
        $this->mock(NotificationsApi::class)->shouldReceive('create');
        $this->startGuestChat();
        $this->inviteGuest();
        $this->take('join', 'first');

        $this->take('leave', 'first');

        $this->assertSame(['joined', 'done'], $this->states());
        $this->assertTrue($this->accessOf(Guest::query()->sole()->actor_id)->isEmpty());
    }

    public function test_a_restored_database_has_no_guest_link_and_no_guest_among_the_members(): void
    {
        $this->mock(NotificationsApi::class)->shouldReceive('create');
        $this->startGuestChat();
        $this->inviteGuest(withEarlier: true);
        $this->take('join', 'first');
        $script = '. "$1/scripts/lib/dumps.sh"; print_link_clearing';
        $clearing = Process::run(['/bin/sh', '-c', $script, 'clearing', base_path()])->throw()->output();

        DB::unprepared($clearing);

        $this->assertSame(0, DB::table('journal_guest_links')->count());
        $this->assertSame(0, DB::table('journal_guest_lines')->count());
        $this->assertTrue($this->accessOf(Guest::query()->sole()->actor_id)->isEmpty());
    }

    /**
     * @return Option<InboxAccess>
     */
    private function accessOf(string $actorId): Option
    {
        $filters = InboxFilters::forAnyOf([$this->host->actorId()])->only($this->inboxId)->withMembers();
        $inbox = $this->domain(InboxesApi::class)->findMany($filters)->sole();

        return $inbox->memberAccessOf($actorId);
    }

    /**
     * @return list<string>
     */
    private function states(): array
    {
        return DB::table('journal_guest_requests')->orderBy('created_at')->pluck('state')->all();
    }
}
