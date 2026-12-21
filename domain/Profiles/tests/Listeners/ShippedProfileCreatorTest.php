<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Listeners;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Events\UserCreated;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\Listeners\ShippedProfileCreator;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfileFilters;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ShippedProfileCreator::class)]
final class ShippedProfileCreatorTest extends EngineTestCase
{
    public function test_the_first_user_gets_the_shipped_profiles_once(): void
    {
        $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->app->make(ShippedProfileCreator::class)->handle(new UserCreated($this->newActor()->actorId()));

        $names = $this->domain(ProfilesApi::class)->findMany(ProfileFilters::all()->limit(20))->pluck('name')->all();

        $this->assertSame([Profile::DEFAULT_NAME, 'Researcher', 'Reviewer'], $names);
    }

    public function test_the_shipped_profiles_run_the_strong_and_the_everyday_model_of_the_first_driver(): void
    {
        $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $provider = $this->app->make(AccountProviderRegistry::class)->all()[0];

        $models = $this->domain(ProfilesApi::class)
            ->findMany(ProfileFilters::all()->limit(20))
            ->pluck('model', 'name')
            ->all();

        $this->assertSame($provider->strongModel()->key(), $models[Profile::DEFAULT_NAME]);
        $this->assertSame($provider->strongModel()->key(), $models['Reviewer']);
        $this->assertSame($provider->everydayModel()->key(), $models['Researcher']);
    }

    public function test_only_the_main_agent_starts_subagents(): void
    {
        $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $starters = Profile::query()->get()
            ->filter(static fn (Profile $profile): bool => $profile->access->dispatchRefusal(true)->isEmpty())
            ->pluck('name')
            ->all();

        $this->assertSame([Profile::DEFAULT_NAME], $starters);
    }
}
