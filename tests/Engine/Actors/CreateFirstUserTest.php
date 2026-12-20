<?php

declare(strict_types=1);

namespace Tests\Engine\Actors;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Actors\Exceptions\SetupClosed;
use App\Engine\Bus\Attributes\SerializedBy;
use App\Engine\Reflection\Reflector;
use App\Events\UserCreated;
use App\Models\User;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateFirstUserCommand::class)]
final class CreateFirstUserTest extends EngineTestCase
{
    public function test_the_user_is_made_with_their_names_and_a_hashed_password(): void
    {
        $this->recordEvents();

        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $stored = User::query()->findOrFail($user->actorId());

        $this->assertSame(['Ada', 'Lovelace', 'ada@example.com'], [
            $stored->first_name,
            $stored->last_name,
            $stored->email,
        ]);

        $this->assertSame(implode(' ', ['Ada', 'Lovelace']), $stored->name);
        $this->assertNotSame('secret-words', $stored->password);
        $this->assertRaised(UserCreated::class);
    }

    public function test_of_two_requests_at_once_only_one_becomes_the_first_user(): void
    {
        $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->assertTrue(Reflector::of(CreateFirstUserCommand::class)->hasAttribute(SerializedBy::class));
        $this->expectException(SetupClosed::class);

        $this->dispatch(new CreateFirstUserCommand('Grace', 'Hopper', 'grace@example.com', 'secret-words'));
    }
}
