<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Instructions;

use App\Engine\Instructions\InstructionComposer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Instructions\ProfileInstructionFilter;
use Domain\Profiles\ProfilesApi;
use Illuminate\Support\Facades\DB;

#[Tests(ProfileInstructionFilter::class)]
final class ProfileInstructionFilterTest extends EngineTestCase
{
    public function test_the_filter_the_brief_the_tools_and_the_dispatch_text_each_read_the_profile_once_however_many_pieces_the_agent_gets(): void
    {
        $this->actor();

        $profile = $this->domain(ProfilesApi::class)->create(CreateProfileData::from([
            'name' => 'Worker',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ]));

        $actors = $this->domain(ActorsApi::class);
        $agent = $actors->findOrFail($actors->create()->id);

        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->getKey()));
        $this->dispatch(new UpdateProfileCommand($profile->id, UpdateProfileData::from(['excludedInstructions' => ['shell']])));

        DB::enableQueryLog();

        $pieces = $this->app->make(InstructionComposer::class)->readingOrderFor($agent);
        $keys = array_column($pieces, 'key');

        $profileReads = array_filter(DB::getQueryLog(), static fn (array $query): bool => str_contains($query['query'], 'from "profiles"'));

        $this->assertNotContains('shell', $keys);
        $this->assertGreaterThan(1, count($keys));
        $this->assertCount(4, $profileReads);
    }
}
