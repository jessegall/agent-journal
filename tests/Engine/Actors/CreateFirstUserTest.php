<?php

declare(strict_types=1);

namespace Tests\Engine\Actors;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use App\Events\UserCreated;
use App\Models\User;

#[CommandTest(CreateFirstUserCommand::class)]
final class CreateFirstUserTest extends EngineTestCase
{
    public function test_the_user_is_made_with_their_names_and_a_hashed_password(): void
    {
        $this->recordEvents();

        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $stored = User::query()->findOrFail($user->getKey());

        $this->assertSame([
            'Ada',
            'Lovelace',
            'ada@example.com',
        ], [
            $stored->first_name,
            $stored->last_name,
            $stored->email,
        ]);

        $this->assertSame(implode(' ', ['Ada', 'Lovelace']), $stored->name);
        $this->assertNotSame('secret-words', $stored->password);
        $this->assertRaised(UserCreated::class);
    }
}
