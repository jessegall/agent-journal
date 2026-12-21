<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Pages\Settings\UsersSettingsPage;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(UsersSettingsPage::class)]
final class UsersSettingsPageTest extends EngineTestCase
{
    private User $owner;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->withExceptionHandling();

        $this->owner = User::ofActor($this->actor());
        $this->owner->is_owner = true;
        $this->owner->joined_at = now()->toImmutable();
        $this->owner->save();
    }

    public function test_an_added_user_gets_a_link_chooses_a_password_and_is_signed_in(): void
    {
        $this->post(route('settings.users.store'), [
            'firstName' => 'Grace',
            'lastName' => 'Hopper',
            'email' => 'Grace@Example.com',
        ])->assertSessionHasNoErrors();

        $grace = User::ofEmail('grace@example.com');
        $link = $this->linkOf($grace);

        $this->signOut();

        $this->get($link)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Password')
            ->where('createHref', fn (string $address): bool => $this->joins($address)));

        $this->assertAuthenticatedAs($grace->refresh());
        $this->assertTrue($grace->hasJoined());

        $this->signOut();

        $this->get($link)->assertRedirect(route('login'));
    }

    public function test_a_link_that_was_changed_opens_nothing(): void
    {
        $this->post(route('settings.users.store'), ['firstName' => 'Grace', 'email' => 'grace@example.com']);

        $link = $this->linkOf(User::ofEmail('grace@example.com'));

        $this->signOut();

        $this->get($link.'0')->assertForbidden();
        $this->get(route('join', $this->owner->id))->assertForbidden();
    }

    public function test_an_email_address_in_use_is_refused_at_its_field(): void
    {
        $this->post(route('settings.users.store'), ['firstName' => 'Ada', 'email' => $this->owner->email])
            ->assertSessionHasErrors('email');
    }

    public function test_someone_who_is_no_owner_finds_no_users_page_and_changes_nobody(): void
    {
        $member = $this->newActor();

        $this->actingAs($member);
        $this->current()->actAs($member);

        $this->get(route('settings.users'))->assertNotFound();
        $this->post(route('settings.users.delete', $this->owner->id));

        $this->assertNotNull(User::query()->find($this->owner->id));
    }

    public function test_an_owner_deletes_another_user(): void
    {
        $other = $this->newActor();

        $this->post(route('settings.users.delete', $other->id))->assertRedirect();

        $this->assertNull(User::query()->find($other->id));
    }

    private function signOut(): void
    {
        Auth::logout();
        Context::flush();
        Inertia::flushShared();
    }

    private function joins(string $address): bool
    {
        $this->post($address, ['password' => 'My-own-words-1'])->assertRedirect('/');

        return true;
    }

    /**
     * The link the Users section gives for the user.
     */
    private function linkOf(User $user): string
    {
        $page = $this->get(route('settings.users'))->assertOk()->viewData('page');
        $links = array_column($page['props']['users']['users'], 'joinHref', 'id');

        return (string) $links[$user->id];
    }
}
