<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Commands\CreateHiddenProfile\CreateHiddenProfileCommand;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\ProfileSearch;
use Domain\Profiles\Resources\ProfileResource;
use Inertia\Testing\AssertableInertia;

#[CommandTest(CreateHiddenProfileCommand::class)]
final class CreateHiddenProfileTest extends EngineTestCase
{
    private const string KEY = 'chat.sample';

    private const string BRIEF = 'Help with the sample, briefly.';

    public function test_the_profile_of_a_key_is_made_once_and_then_gets_the_new_values(): void
    {
        $this->actor();

        $first = $this->hiddenProfile('Help with the sample.');
        $second = $this->hiddenProfile(self::BRIEF);

        $this->assertSame($first->id, $second->id);

        $this->assertDatabaseHas('profiles', [
            'key' => self::KEY,
            'brief' => self::BRIEF,
        ]);
    }

    public function test_no_list_page_search_or_read_gives_it(): void
    {
        $this->actor();

        $hidden = $this->hiddenProfile('Help with the sample.');
        $profiles = $this->domain(ProfilesApi::class);

        $this->get('/profiles')->assertInertia(fn (AssertableInertia $page) => $page->has('results.items', 0));

        $this->assertCount(0, $profiles->all());
        $this->assertTrue($profiles->find($hidden->id)->isEmpty());
        $this->assertSame([], $this->app->make(ProfileSearch::class)->search($hidden->name, 5));
    }

    public function test_it_is_neither_changed_nor_deleted_by_hand(): void
    {
        $this->actor();

        $hidden = $this->hiddenProfile('Help with the sample.');

        $this->assertThrows(fn () => $this->dispatch(new UpdateProfileCommand($hidden->id, UpdateProfileData::from(['name' => 'Mine']))), ProfileRefused::class);
        $this->assertThrows(fn () => $this->dispatch(new DeleteProfileCommand($hidden->id)), ProfileRefused::class);
    }

    private function hiddenProfile(string $brief): ProfileResource
    {
        $data = CreateProfileData::from([
            'name' => 'Sample helper',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => $brief,
        ]);

        return $this->dispatch(new CreateHiddenProfileCommand(self::KEY, $data));
    }
}
