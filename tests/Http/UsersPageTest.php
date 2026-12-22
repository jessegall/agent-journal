<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Pages\Users\UsersPage;
use App\Models\User;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(UsersPage::class)]
final class UsersPageTest extends EngineTestCase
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

        $this->owner = User::ofActor($this->actor());
        $this->owner->is_owner = true;
        $this->owner->joined_at = now()->toImmutable();
        $this->owner->save();

        $this->actingAs($this->owner);
    }

    public function test_an_added_user_gets_a_link_chooses_a_password_and_is_signed_in(): void
    {
        $this->post(route('users.store'), [
            'firstName' => 'Grace',
            'lastName' => 'Hopper',
            'email' => 'Grace@Example.com',
        ])->assertSessionHasNoErrors();

        $grace = User::ofEmail('grace@example.com');
        $link = $this->linkOf($grace);

        $this->signOut();

        $this->get($link)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Password')
            ->where('createHref', $this->joins(?)));

        $this->assertAuthenticatedAs($grace->refresh());
        $this->assertTrue($grace->hasJoined());

        $this->signOut();

        $this->get($link)->assertRedirect(route('login'));
    }

    public function test_a_link_that_was_changed_opens_nothing(): void
    {
        $this->post(route('users.store'), ['firstName' => 'Grace', 'email' => 'grace@example.com']);

        $link = $this->linkOf(User::ofEmail('grace@example.com'));

        $this->signOut();

        $this->get($link.'0')->assertForbidden();
        $this->get(route('join', $this->owner->id))->assertForbidden();
    }

    public function test_an_email_address_in_use_is_refused_at_its_field(): void
    {
        $this->post(route('users.store'), ['firstName' => 'Ada', 'email' => $this->owner->email])
            ->assertSessionHasErrors('email');
    }

    public function test_someone_who_is_no_owner_finds_no_users_page_and_changes_nobody(): void
    {
        $member = $this->newActor();

        $this->actingAs($member);
        $this->current()->actAs($member);

        $this->get(route('users.index'))->assertNotFound();
        $this->post(route('users.delete', $this->owner->id));

        $this->assertNotNull(User::query()->find($this->owner->id));
    }

    public function test_deleting_names_what_only_that_user_has(): void
    {
        $other = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->create(label: 'Theirs', members: [$other]);
        $inboxes->create(label: 'Shared', members: [$other, $this->owner]);

        $page = $this->get(route('users.index'))->assertOk()->viewData('page');
        $deletes = array_column($page['props']['users']['users'], 'delete', 'id');

        $this->assertStringContainsString(' 1 chat.', $deletes[$other->id]['confirmLine']);
        $this->assertNull($deletes[$this->owner->id] ?? null);
    }

    public function test_a_page_says_whether_its_viewer_is_an_owner(): void
    {
        $member = $this->newActor();

        $this->get(route('settings'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('viewer.type', 'owner')
            ->where('navigation.items', static fn (Collection $items): bool => $items->contains('label', 'Users')));

        $this->actingAs($member);

        $this->get(route('settings'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('viewer.type', 'member')
            ->where('navigation.items', static fn (Collection $items): bool => ! $items->contains('label', 'Users')));
    }

    public function test_an_owner_deletes_another_user(): void
    {
        $other = $this->newActor();

        $this->post(route('users.delete', $other->id))->assertRedirect();

        $this->assertNull(User::query()->find($other->id));
    }

    /**
     * @return void
     */
    private function signOut(): void
    {
        Auth::logout();
        Context::flush();
        Inertia::flushShared();
    }

    /**
     * @param  string  $address
     * @return bool
     */
    private function joins(string $address): bool
    {
        $this->post($address, ['password' => 'My-own-words-1'])->assertRedirect('/');

        return true;
    }

    /**
     * The link the Users page gives for the user.
     */
    private function linkOf(User $user): string
    {
        $page = $this->get(route('users.index'))->assertOk()->viewData('page');
        $links = array_column($page['props']['users']['users'], 'joinHref', 'id');

        return (string) $links[$user->id];
    }
}
