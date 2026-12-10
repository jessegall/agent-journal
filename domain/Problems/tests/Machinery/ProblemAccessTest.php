<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Machinery;

use Domain\Problems\Support\ProblemAccess;
use Domain\Problems\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * Only the journal's admitted owner may see or act on problems: an inbox member, a guest and another user may not
 * (stories 'An inbox member requests optional problem props directly' and 'A guest guesses a problem action URL').
 */
#[TestsMachinery(ProblemAccess::class)]
final class ProblemAccessTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_owner_is_the_owner(): void
    {
        $this->journal->owner();

        $this->assertTrue($this->access()->isOwner());
    }

    public function test_an_inbox_member_is_not(): void
    {
        $this->journal->owner()->user('Sam')->admitInboxMember('Sam')->actAsInboxMember('Sam');

        $this->assertFalse($this->access()->isOwner());
    }

    public function test_a_guest_is_not(): void
    {
        $this->journal->owner()->asGuest();

        $this->assertFalse($this->access()->isOwner());
    }

    public function test_another_user_is_not(): void
    {
        $this->journal->owner()->user('Kim')->actAs('Kim');

        $this->assertFalse($this->access()->isOwner());
    }

    private function access(): ProblemAccess
    {
        return $this->app->make(ProblemAccess::class);
    }
}
