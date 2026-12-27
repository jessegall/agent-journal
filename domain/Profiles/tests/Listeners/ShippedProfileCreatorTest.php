<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Listeners;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Events\UserCreated;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Jobs\WriteShippedProfiles;
use Domain\Profiles\Listeners\ShippedProfileCreator;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfileFilters;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ShippedProfileCreator::class)]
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

        $this->assertSame($provider->models()->strong()->key(), $models[Profile::DEFAULT_NAME]);
        $this->assertSame($provider->models()->strong()->key(), $models['Reviewer']);
        $this->assertSame($provider->models()->everyday()->key(), $models['Researcher']);
    }

    public function test_only_the_main_agent_starts_children(): void
    {
        $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $starters = Profile::query()->get()
            ->filter(static fn (Profile $profile): bool => $profile->access->dispatchRefusal(true)->isEmpty())
            ->pluck('name')
            ->all();

        $this->assertSame([Profile::DEFAULT_NAME], $starters);
    }

    #[WritesRecords('a profile as an earlier version shipped it')]
    public function test_an_install_brings_a_changed_shipped_profile_back_to_how_it_ships(): void
    {
        $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        Profile::query()->where('shipped_key', 'reviewer')->update(['brief' => 'An old brief.']);

        $this->writeShipped();

        $brief = Profile::query()->where('shipped_key', 'reviewer')->value('brief');

        $this->assertSame(__('profiles.listeners.shipped_creator.shipped.brief.review_the_change'), $brief);
    }

    #[WritesRecords('a profile an earlier version shipped')]
    public function test_an_install_takes_away_a_profile_no_longer_shipped_and_leaves_a_users_own(): void
    {
        $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $old = Profile::query()->where('shipped_key', 'researcher')->sole();
        $old->forceFill(['shipped_key' => 'old-helper', 'name' => 'Old helper'])->save();
        $own = Profile::query()->where('shipped_key', 'reviewer')->sole()->replicate(['number']);
        $own->forceFill(['shipped_key' => null, 'name' => 'My reviewer', 'brief' => 'Mine.'])->save();

        $this->writeShipped();

        $names = Profile::query()->orderBy('name')->pluck('name')->all();

        $this->assertSame([Profile::DEFAULT_NAME, 'My reviewer', 'Researcher', 'Reviewer'], $names);
    }

    public function test_a_shipped_profile_cannot_be_changed_or_deleted(): void
    {
        $ada = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $reviewer = Profile::query()->where('shipped_key', 'reviewer')->sole();

        $this->current()->actAs($ada);

        $rename = new UpdateProfileCommand($reviewer->id, UpdateProfileData::new(name: 'My reviewer'));

        $this->assertThrows(fn () => $this->dispatch($rename), ProfileRefused::class);
        $this->assertThrows(fn () => $reviewer->delete(), ProfileRefused::class);
        $this->assertSame('Reviewer', $reviewer->fresh()?->name);
    }

    /**
     * Runs the job that keeps the shipped profiles in line.
     */
    private function writeShipped(): void
    {
        $this->app->call([new WriteShippedProfiles(), 'handle']);
    }
}
