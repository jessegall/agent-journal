<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Web;

use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Support\ListAudience;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A list's refresh reaches only the users the read policy of its model admits; a list no module registered keeps
 * every user it was given.
 */
#[TestsMachinery(ListAudience::class)]
final class ListAudienceTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_agent_list_admits_the_owner_and_not_an_inbox_member(): void
    {
        $this->journal->owner()->user('Member')->admitInboxMember('Member');
        $ownerId = $this->journal->ownerUser()->id;
        $memberId = $this->journal->userCalled('Member')->id;
        $audience = $this->app->make(ListAudience::class);

        $agents = $audience->admittedTo(ListSubject::of(PageData::AgentsList), [$ownerId, $memberId]);
        $comments = $audience->admittedTo(ListSubject::of(PageData::Comments), [$ownerId, $memberId]);

        $this->assertSame([$ownerId], $agents);
        $this->assertSame([$ownerId, $memberId], $comments);
    }
}
