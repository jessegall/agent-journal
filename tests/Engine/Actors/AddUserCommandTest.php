<?php

declare(strict_types=1);

namespace Tests\Engine\Actors;

use App\Engine\Actors\Commands\AddUser\AddUserCommand;
use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Actors\Exceptions\UserRefused;
use App\Models\User;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AddUserCommand::class)]
final class AddUserCommandTest extends EngineTestCase
{
    private User $owner;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
    }

    public function test_an_email_address_belongs_to_one_user(): void
    {
        $this->assertRefused(fn () => $this->add('ada@example.com'));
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
