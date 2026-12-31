<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Controllers\Users\DeleteUserController;
use App\Models\User;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ConfirmsPasswords;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteUserController::class)]
final class DeleteUserControllerTest extends EngineTestCase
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

    public function test_someone_who_is_no_owner_deletes_nobody(): void
    {
        $member = $this->newActor();

        $this->actingAs($member);
        $this->current()->actAs($member);

        $this->post(route('users.delete', $this->owner->id))->assertNotFound();

        $this->assertNotNull(User::query()->find($this->owner->id));
    }

    public function test_an_owner_deletes_another_user(): void
    {
        $other = $this->newActor();

        $this->openBrowser();

        $question = $this->post(route('users.delete', $other->id));

        $this->assertNotNull(User::query()->find($other->id));

        $this->confirmPassword($question)->assertRedirect();

        $this->assertNull(User::query()->find($other->id));
    }
}
