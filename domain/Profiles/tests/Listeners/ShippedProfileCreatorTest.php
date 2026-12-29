<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Listeners;

use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Domains\Exceptions\ShippedRefused;
use App\Engine\Domains\ShippedText;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Events\UserCreated;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\Data\UpdateProfileData;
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
    private const array SHIPPED = [
        'Builder',
        Profile::DEFAULT_NAME,
        'Debugger',
        'Functional designer',
        'Quick helper',
        'Researcher',
        'Reviewer',
        'UI designer',
    ];

    public function test_the_first_user_gets_the_shipped_profiles_once(): void
    {
        $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->app->make(ShippedProfileCreator::class)->handle(new UserCreated($this->newActor()->actorId()));

        $names = $this->domain(ProfilesApi::class)->findMany(ProfileFilters::all()->limit(20))->pluck('name')->all();

        $this->assertEqualsCanonicalizing(self::SHIPPED, $names);
    }

    public function test_each_shipped_profile_has_a_line_and_the_model_of_its_strength_on_every_driver(): void
    {
        $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $profiles = Profile::query()->get()->keyBy('name');

        $this->assertSame(['opus', 'xhigh'], [$profiles['Reviewer']->model, $profiles['Reviewer']->effort]);
        $this->assertSame('haiku', $profiles['Quick helper']->model);
        $this->assertSame('codex', $profiles['Functional designer']->driver->key());
        $this->assertSame(
            [['opus', 'xhigh'], ['gpt-6.2-sol', 'xhigh']],
            array_map(static fn ($choice): array => [$choice->model, $choice->effort], $profiles['UI designer']->choices),
        );
        $this->assertTrue($profiles->every(static fn (Profile $profile): bool => $profile->description->isDefined()));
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
        $old = Profile::query()->where('shipped_key', 'reviewer')->sole();
        $old->forceFill([
            'brief' => 'An old brief.',
            'shipped_digests' => [...$old->shipped_digests, 'brief' => ShippedText::digestOf('An old brief.')],
        ])->save();

        $this->writeShipped();

        $brief = Profile::query()->where('shipped_key', 'reviewer')->value('brief');

        $this->assertSame(__('profiles.listeners.shipped_creator.shipped.reviewer.brief'), $brief);
    }

    #[WritesRecords('a profile an earlier version shipped')]
    public function test_an_install_takes_away_a_profile_no_longer_shipped_and_leaves_a_users_own(): void
    {
        $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $old = Profile::query()->where('shipped_key', 'researcher')->sole();
        $old->forceFill([
            'shipped_key' => 'old-helper',
            'name' => 'Old helper',
            'shipped_digests' => [...$old->shipped_digests, 'name' => ShippedText::digestOf('Old helper')],
        ])->save();
        $own = Profile::query()->where('shipped_key', 'reviewer')->sole()->replicate(['number']);
        $own->forceFill(['shipped_key' => null, 'name' => 'My reviewer', 'brief' => 'Mine.'])->save();

        $this->writeShipped();

        $names = Profile::query()->orderBy('name')->pluck('name')->all();

        $this->assertContains('My reviewer', $names);
        $this->assertNotContains('Old helper', $names);
        $this->assertCount(9, $names);
    }

    public function test_a_brief_a_user_changed_stays_after_an_update(): void
    {
        $ada = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $this->current()->actAs($ada);
        $reviewer = Profile::query()->where('shipped_key', 'reviewer')->sole();

        $this->dispatch(new UpdateProfileCommand($reviewer->id, UpdateProfileData::new(brief: 'Mine.')));
        $this->writeShipped();

        $this->assertSame('Mine.', Profile::query()->where('shipped_key', 'reviewer')->sole()->brief);
    }

    public function test_the_coordinator_is_not_deleted(): void
    {
        $ada = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));
        $this->current()->actAs($ada);
        $coordinator = Profile::query()->where('shipped_key', Profile::DEFAULT_KEY)->sole();

        $this->assertThrows(fn () => $coordinator->delete(), ShippedRefused::class);
    }

    /**
     * Runs the job that keeps the shipped profiles in line.
     */
    private function writeShipped(): void
    {
        $this->app->call([new WriteShippedProfiles(), 'handle']);
    }
}
