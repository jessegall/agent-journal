<?php

declare(strict_types=1);

namespace Tests\Engine\Actors;

use App\Engine\Actors\Commands\AddUser\AddUserCommand;
use App\Engine\Actors\Commands\ChangeUserRole\ChangeUserRoleCommand;
use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Actors\Commands\DeleteUser\DeleteUserCommand;
use App\Engine\Actors\Commands\JoinAsUser\JoinAsUserCommand;
use App\Engine\Actors\Exceptions\UserRefused;
use App\Models\User;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChangeUserRoleCommand::class)]
final class ChangeUserRoleTest extends EngineTestCase
{
    private User $owner;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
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

        $this->assertRefused(fn () => $this->as($this->owner, new ChangeUserRoleCommand($user->id, true)));

        $this->dispatch(new JoinAsUserCommand($user->id, 'My-own-words-1'));

        $this->assertRefused(fn () => $this->as($this->owner, new ChangeUserRoleCommand($this->owner->id, false)));

        $this->as($this->owner, new ChangeUserRoleCommand($user->id, true));
        $this->as($this->owner, new ChangeUserRoleCommand($this->owner->id, false));

        $this->assertFalse($this->owner->refresh()->is_owner);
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
