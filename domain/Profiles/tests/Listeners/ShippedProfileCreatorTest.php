<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Listeners;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Listeners\ShippedProfileCreator;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesApi;

#[ListenerTest(ShippedProfileCreator::class)]
final class ShippedProfileCreatorTest extends EngineTestCase
{
    public function test_the_first_user_gets_the_shipped_profiles_once(): void
    {
        $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $this->dispatch(new CreateFirstUserCommand('Grace', 'Hopper', 'grace@example.com', 'secret-words'));

        $names = $this->domain(ProfilesApi::class)->all()->pluck('name')->all();

        $this->assertSame([Profile::DEFAULT_NAME, 'Researcher', 'Reviewer'], $names);
    }
}
