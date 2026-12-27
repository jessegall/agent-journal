<?php

declare(strict_types=1);

namespace Tests\Engine\Actors;

use App\Engine\Actors\Commands\AddUser\AddUserCommand;
use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Actors\Commands\JoinAsUser\JoinAsUserCommand;
use App\Engine\Actors\Exceptions\UserRefused;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JoinAsUserCommand::class)]
final class JoinAsUserTest extends EngineTestCase
{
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
