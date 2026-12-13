<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Drivers\Claude\Effort;
use App\Engine\Drivers\Accounts\Exceptions\DriverSettingRefused;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Events\ProfileUpdated;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Resources\ProfileResource;
use Illuminate\Support\Facades\DB;

#[Tests(UpdateProfileCommand::class)]
final class UpdateProfileTest extends EngineTestCase
{
    public function test_the_segments_given_change(): void
    {
        $profile = $this->profile();

        $this->recordEvents();

        $updated = $this->dispatch(new UpdateProfileCommand($profile->id, UpdateProfileData::from(['model' => 'opus'])));

        $this->assertSame('opus', $updated->model);
        $this->assertRaised(ProfileUpdated::class);
    }

    public function test_a_model_no_longer_offered_stays_until_the_start_changes(): void
    {
        $profile = $this->profile();

        DB::table('profiles')->update(['model' => 'retired']);

        $renamed = $this->dispatch(new UpdateProfileCommand($profile->id, UpdateProfileData::from([
            'name' => 'Builder',
            'program' => 'claude',
            'model' => 'retired',
        ])));

        $this->assertSame('retired', $renamed->model);

        $change = new UpdateProfileCommand($profile->id, UpdateProfileData::from(['effort' => Effort::High->value]));

        $this->assertThrows(fn () => $this->dispatch($change), DriverSettingRefused::class);
    }

    private function profile(): ProfileResource
    {
        $this->actor();

        return $this->domain(ProfilesApi::class)->create(CreateProfileData::from([
            'name' => 'Worker',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ]));
    }
}
