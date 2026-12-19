<?php

declare(strict_types=1);

namespace Tests\Engine\Actors;

use App\Engine\Actors\Commands\ConfirmTwoStep\ConfirmTwoStepCommand;
use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use App\Events\UserTwoStepConfirmed;
use App\Models\User;

#[CommandTest(ConfirmTwoStepCommand::class)]
final class ConfirmTwoStepTest extends EngineTestCase
{
    public function test_the_signed_in_user_gets_two_step_turned_on(): void
    {
        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->recordEvents();

        $this->asActor($user, fn (): mixed => $this->dispatch(new ConfirmTwoStepCommand()));

        $this->assertNotNull(User::query()->findOrFail($user->actorId())->two_factor_confirmed_at);
        $this->assertRaised(UserTwoStepConfirmed::class);
    }
}
