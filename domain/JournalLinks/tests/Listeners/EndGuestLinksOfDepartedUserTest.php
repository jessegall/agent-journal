<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Listeners;

use App\Engine\Actors\Commands\DeleteUser\DeleteUserCommand;
use Domain\JournalLinks\Listeners\EndGuestLinksOfDepartedUser;
use Domain\JournalLinks\Tests\Support\SeedsGuestChats;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndGuestLinksOfDepartedUser::class)]
final class EndGuestLinksOfDepartedUserTest extends EngineTestCase
{
    use SeedsGuestChats;

    public function test_deleting_a_user_ends_the_guest_links_they_made(): void
    {
        $this->startGuestChat();
        $this->inviteGuest();
        $owner = $this->newActor();

        $this->current()->actAs($owner);
        $this->actingAs($owner);
        $this->makeOwner($owner);
        $this->dispatch(new DeleteUserCommand($this->host->actorId()));

        $this->assertNotNull(DB::table('journal_guest_links')->sole()->ended_at);
    }
}
