<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Api;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Profiles\Commands\AddHiddenProfileAgent\AddHiddenProfileAgentCommand;
use Domain\Profiles\Commands\CreateHiddenProfile\CreateHiddenProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Tests\Support\SeedsProfiles;

#[Tests(ProfilesApi::class)]
final class OfferedProfileFinderTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsProfiles;

    private const string KEY = 'scripts.editor';

    public function test_an_agent_on_an_offered_profile_has_it_and_its_name_is_read_by_id(): void
    {
        $this->actor();

        $profile = $this->profile(['name' => 'Reviewer']);
        $agent = $this->agentActor();
        $profiles = $this->domain(ProfilesApi::class);

        $profiles->addAgent($profile->id, $agent->getKey());

        $this->assertSame($profile->id, $profiles->offeredForAgent($agent->getKey())->get()->id);
        $this->assertSame($profile->id, $profiles->lockedOffered($profile->id)->get()->id);
        $this->assertSame([$profile->id => 'Reviewer'], $profiles->offeredByIds([$profile->id]));
    }

    public function test_a_hidden_profile_is_never_read_as_offered(): void
    {
        $this->actor();

        $data = CreateProfileData::from([
            'name' => 'Editor',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Edit the script.',
        ]);

        $hidden = $this->dispatch(new CreateHiddenProfileCommand(self::KEY, $data));
        $agent = $this->agentActor();
        $profiles = $this->domain(ProfilesApi::class);

        $this->dispatch(new AddHiddenProfileAgentCommand(self::KEY, $agent->getKey()));

        $this->assertTrue($profiles->offeredForAgent($agent->getKey())->isEmpty());
        $this->assertTrue($profiles->lockedOffered($hidden->id)->isEmpty());
        $this->assertSame([], $profiles->offeredByIds([$hidden->id]));
    }
}
