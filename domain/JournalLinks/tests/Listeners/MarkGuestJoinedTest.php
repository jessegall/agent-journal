<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Listeners;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\JournalLinks\Listeners\MarkGuestJoined;
use Domain\Chat\ChatDomain;
use Domain\JournalLinks\Tests\Support\SeedsGuestChats;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkGuestJoined::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class MarkGuestJoinedTest extends EngineTestCase
{
    use SeedsGuestChats;

    public function test_the_chat_marks_where_a_guest_joined(): void
    {
        $this->startGuestChat();
        $this->inviteGuest();

        $this->take('join', self::SESSION);

        $this->assertSame(1, DB::table('chat_marks')->where('type', 'record')->count());
    }
}
