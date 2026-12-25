<?php

declare(strict_types=1);

namespace Tests\Engine\Actors;

use App\Engine\Actors\Commands\AddUser\AddUserCommand;
use App\Engine\Actors\Commands\ChangeUserRole\ChangeUserRoleCommand;
use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Actors\Commands\DeleteUser\DeleteUserCommand;
use App\Engine\Actors\Commands\JoinAsUser\JoinAsUserCommand;
use App\Engine\Actors\Exceptions\UserRefused;
use App\Engine\Actors\Models\Actor;
use App\Models\User;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Hash;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(AddUserCommand::class)]
#[CommandTest(JoinAsUserCommand::class)]
#[CommandTest(DeleteUserCommand::class)]
#[CommandTest(ChangeUserRoleCommand::class)]
final class AddUserCommandTest extends EngineTestCase
{
    use SeedsInbox;

    private User $owner;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
    }

    public function test_an_added_user_joins_once_with_a_password_of_their_own(): void
    {
        $user = $this->add('grace@example.com');

        $this->assertFalse($user->hasJoined());
        $this->assertFalse($user->is_owner);

        $this->dispatch(new JoinAsUserCommand($user->id, 'My-own-words-1'));

        $user->refresh();

        $this->assertTrue($user->hasJoined());
        $this->assertTrue(Hash::check('My-own-words-1', $user->password));

        $this->assertRefused(fn () => $this->dispatch(new JoinAsUserCommand($user->id, 'Another-word-1')));
    }

    public function test_an_email_address_belongs_to_one_user(): void
    {
        $this->assertRefused(fn () => $this->add('ada@example.com'));
    }

    public function test_only_an_owner_manages_the_users(): void
    {
        $user = $this->add('grace@example.com');

        $this->assertRefused(fn () => $this->as($user, new AddUserCommand('Alan', 'Turing', 'alan@example.com')));
        $this->assertRefused(fn () => $this->as($user, new ChangeUserRoleCommand($user->id, true)));
        $this->assertRefused(fn () => $this->as($user, new DeleteUserCommand($this->owner->id)));
    }

    public function test_an_owner_who_can_sign_in_always_stays(): void
    {
        $user = $this->add('grace@example.com');

        $this->as($this->owner, new ChangeUserRoleCommand($user->id, true));

        $this->assertRefused(fn () => $this->as($this->owner, new ChangeUserRoleCommand($this->owner->id, false)));

        $this->dispatch(new JoinAsUserCommand($user->id, 'My-own-words-1'));
        $this->as($this->owner, new ChangeUserRoleCommand($this->owner->id, false));

        $this->assertFalse($this->owner->refresh()->is_owner);
    }

    public function test_an_owner_deletes_another_user_and_never_themselves(): void
    {
        $user = $this->add('grace@example.com');

        $this->assertRefused(fn () => $this->as($this->owner, new DeleteUserCommand($this->owner->id)));

        $this->as($this->owner, new DeleteUserCommand($user->id));

        $this->assertNull(User::query()->find($user->id));
        $this->assertSame('Grace Hopper', Actor::query()->findOrFail($user->id)->name->get());
    }

    public function test_a_chat_only_the_deleted_user_was_in_goes_to_the_owner(): void
    {
        $user = $this->add('grace@example.com');
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->openInbox('Own', [$user])->id;

        $this->as($this->owner, new DeleteUserCommand($user->id));

        $inbox = $inboxes->findMany(InboxFilters::all()->withMembers()->only($inboxId))[$inboxId];

        $this->assertContains($this->owner->id, $inbox->memberActorIds());
    }

    private function add(string $email): User
    {
        return $this->as($this->owner, new AddUserCommand('Grace', 'Hopper', $email));
    }

    private function as(User $user, object $command): mixed
    {
        return $this->asActor($user, fn (): mixed => $this->dispatch($command));
    }

    private function assertRefused(callable $change): void
    {
        try {
            $change();
        } catch (UserRefused) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('The change was not refused.');
    }
}
