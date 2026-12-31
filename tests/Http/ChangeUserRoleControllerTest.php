<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\JournalOwners;
use App\Http\Controllers\Users\ChangeUserRoleController;
use App\Models\User;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ConfirmsPasswords;
use Tests\Support\EngineTestCase;

#[TestSubject(ChangeUserRoleController::class)]
final class ChangeUserRoleControllerTest extends EngineTestCase
{
    use ConfirmsPasswords;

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
        $other->joined_at = now()->toImmutable();
        $other->save();

        $this->openBrowser();

        $this->assertFalse($this->app->make(JournalOwners::class)->includes($other));

        $question = $this->post(route('users.role', $other->id), ['owner' => true]);

        $this->assertFalse($this->app->make(JournalOwners::class)->includes($other));
        $this->confirmPassword($question)->assertRedirect();
        $this->assertTrue($this->app->make(JournalOwners::class)->includes($other));

        $back = $this->post(route('users.role', $other->id), ['owner' => false]);

        $this->confirmPassword($back)->assertRedirect();
        $this->assertFalse($this->app->make(JournalOwners::class)->includes($other));
    }

    public function test_a_user_who_has_not_joined_cannot_be_made_an_owner(): void
    {
        $invited = $this->newActor();

        $this->openBrowser();

        $question = $this->post(route('users.role', $invited->id), ['owner' => true]);

        $this->confirmPassword($question)->assertSessionHasErrors('form');

        $this->assertFalse($this->app->make(JournalOwners::class)->includes($invited));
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
