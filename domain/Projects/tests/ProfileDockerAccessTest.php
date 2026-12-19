<?php

declare(strict_types=1);

namespace Domain\Projects\Tests;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Projects\Support\ProfileDockerAccess;
use Illuminate\Support\Str;
use Override;

#[Tests(ProfileDockerAccess::class)]
final class ProfileDockerAccessTest extends EngineTestCase
{
    use SeedsProfiles;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_an_agent_allowed_to_write_anywhere_and_run_commands_can_use_docker(): void
    {
        $agent = $this->agentActor();

        $this->dispatch(new AddProfileAgentCommand($this->profile()->id, $agent->actorId()));

        $this->assertTrue($this->docker()->allowsDocker($agent->actorId()));
    }

    public function test_an_agent_held_to_some_folders_is_refused(): void
    {
        $access = ProfileAccessData::from(['folders' => ['src']]);
        $agent = $this->agentActor();

        $this->dispatch(new AddProfileAgentCommand($this->profile(['access' => $access])->id, $agent->actorId()));

        $this->assertFalse($this->docker()->allowsDocker($agent->actorId()));
    }

    public function test_an_agent_that_cannot_run_commands_is_refused(): void
    {
        $access = ProfileAccessData::from(['tools' => [ToolType::Write]]);
        $agent = $this->agentActor();

        $this->dispatch(new AddProfileAgentCommand($this->profile(['access' => $access])->id, $agent->actorId()));

        $this->assertFalse($this->docker()->allowsDocker($agent->actorId()));
    }

    public function test_an_actor_on_no_profile_is_refused(): void
    {
        $this->assertFalse($this->docker()->allowsDocker(Str::ulid()->toString()));
    }

    private function docker(): ProfileDockerAccess
    {
        return $this->app->make(ProfileDockerAccess::class);
    }
}
