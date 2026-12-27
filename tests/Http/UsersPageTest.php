<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\Users\AddUserDialog;
use App\Http\Dialogs\Users\UserAddedDialog;
use App\Http\Pages\Users\UsersPage;
use App\Http\Requests\AddUserRequest;
use App\Models\User;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Illuminate\Testing\TestResponse;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia;
use Override;
use Symfony\Component\HttpFoundation\Response;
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

        $this->owner = $this->makeOwner(User::ofActor($this->actor()));
        $this->owner->joined_at = now()->toImmutable();
        $this->owner->save();

        $this->actingAs($this->owner);
    }

    public function test_an_added_user_gets_a_link_chooses_a_password_and_is_signed_in(): void
    {
        $this->add([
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
        $this->add(['firstName' => 'Grace', 'email' => 'grace@example.com']);

        $link = $this->linkOf(User::ofEmail('grace@example.com'));

        $this->signOut();

        $this->get($link.'0')->assertForbidden();
        $this->get(route('join', $this->owner->id))->assertForbidden();
    }

    public function test_an_email_address_in_use_is_refused_at_its_field(): void
    {
        $this->add(['firstName' => 'Ada', 'email' => $this->owner->email])->assertSessionHasErrors('email');
    }

    public function test_adding_a_user_goes_on_to_the_link_of_that_user(): void
    {
        $steps = $this->assertDialog(route('users.index'), self::firstStep(), static fn (AssertableInertia $page) => $page
            ->where('dialog.addHref', route('users.store')));

        $this->add(['firstName' => 'Grace', 'email' => 'grace@example.com'])
            ->assertInertiaFlash('dialog.key', $steps['linkStep']['dialog']['key']);

        $grace = User::ofEmail('grace@example.com');

        $this->assertDialog(route('users.index'), self::linkStep($grace), fn (AssertableInertia $page) => $page
            ->where('dialog.openedAs.recordId', $grace->id)
            ->where('dialog.user.id', $grace->id)
            ->where('dialog.user.joinHref', $this->linkOf($grace)));
    }

    public function test_the_step_of_a_user_who_joined_gives_no_link(): void
    {
        $this->assertDialog(route('users.index'), self::linkStep($this->owner), fn (AssertableInertia $page) => $page
            ->where('dialog.user.id', $this->owner->id)
            ->where('dialog.user.joinHref', null));
    }

    public function test_someone_who_is_no_owner_opens_neither_step_over_a_page_they_see(): void
    {
        $member = $this->newActor();

        $this->actingAs($member);
        $this->current()->actAs($member);

        $this->assertDialogNotFound(route('settings'), self::firstStep());
        $this->assertDialogNotFound(route('settings'), self::linkStep($this->owner));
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

        $inboxes->createFor($other, 'Theirs', [$other]);
        $inboxes->createFor($this->owner, 'Shared', [$other, $this->owner]);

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
     * Sends the form of the first step.
     *
     * @param  array<string, string>  $user
     * @return TestResponse<Response>
     */
    private function add(array $user): TestResponse
    {
        return $this->from(route('users.index'))->post(route('users.store'), [
            ...$user,
            AddUserRequest::NEXT_DIALOG => DialogReferenceData::to(UserAddedDialog::class)->key,
        ]);
    }

    /**
     * The dialog that takes who to add.
     */
    private static function firstStep(): DialogReferenceData
    {
        return DialogReferenceData::to(AddUserDialog::class);
    }

    /**
     * The dialog with the link of the user.
     */
    private static function linkStep(User $user): DialogReferenceData
    {
        return DialogReferenceData::forRecord(UserAddedDialog::class, $user->id);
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
