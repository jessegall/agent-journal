<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\JournalOwners;
use App\Http\Controllers\Users\ChangeUserRoleController;
use App\Models\User;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChangeUserRoleController::class)]
final class ChangeUserRoleControllerTest extends EngineTestCase
{
    private User $owner;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->withExceptionHandling();

        $this->owner = $this->makeOwner(User::ofActor($this->actor()));
        $this->owner->joined_at = now()->toImmutable();
        $this->owner->save();

        $this->actingAs($this->owner);
    }

    public function test_an_owner_makes_another_user_an_owner_and_takes_it_back(): void
    {
        $other = $this->newActor();

        $this->assertFalse($this->app->make(JournalOwners::class)->includes($other));
        $this->post(route('users.role', $other->id), ['owner' => true])->assertRedirect();
        $this->assertTrue($this->app->make(JournalOwners::class)->includes($other));

        $this->post(route('users.role', $other->id), ['owner' => false])->assertRedirect();
        $this->assertFalse($this->app->make(JournalOwners::class)->includes($other));
    }

    public function test_someone_who_is_no_owner_changes_no_role(): void
    {
        $member = $this->newActor();

        $this->actingAs($member);
        $this->current()->actAs($member);

        $this->post(route('users.role', $member->id), ['owner' => true])->assertNotFound();

        $this->assertFalse($this->app->make(JournalOwners::class)->includes($member));
    }
}
