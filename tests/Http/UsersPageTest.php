<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\Users\AddUserDialog;
use App\Http\Dialogs\Users\UserAddedDialog;
use App\Http\Pages\Users\UsersPage;
use App\Models\User;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UsersPage::class)]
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

    public function test_someone_who_is_no_owner_finds_no_users_page(): void
    {
        $member = $this->newActor();

        $this->actingAs($member);
        $this->current()->actAs($member);

        $this->get(route('users.index'))->assertNotFound();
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

    public function test_a_new_role_and_a_delete_bring_the_users_again(): void
    {
        $member = $this->newActor();
        $member->joined_at = now()->toImmutable();
        $member->save();

        $page = $this->get(route('users.index'))->assertOk()->viewData('page');
        $card = collect($page['props']['users']['users'])->firstWhere('id', $member->id);

        $this->assertSame(['users'], $card['changeRole']['only']);
        $this->assertSame(['users'], $card['delete']['only']);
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
}
