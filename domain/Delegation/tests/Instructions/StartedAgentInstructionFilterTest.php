<?php

declare(strict_types=1);

namespace Domain\Delegation\Tests\Instructions;

use App\Engine\Instructions\RefusedKeyReader;
use Domain\Delegation\Instructions\StartedAgentInstructionFilter;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartedAgentInstructionFilter::class)]
final class StartedAgentInstructionFilterTest extends EngineTestCase
{
    use SeedsNativeHosts;
    use SeedsProfiles;

    /**
     * The key of the skill.
     */
    private const string SKILL = 'subagents';

    public function test_only_an_agent_that_can_start_children_reads_the_skill_on_them(): void
    {
        $this->assertNotContains(self::SKILL, $this->refusedOnProfile(true));
        $this->assertContains(self::SKILL, $this->refusedOnProfile(false));
    }

    /**
     * The keys of the texts an agent on a profile with journal child agents on or off does not read.
     *
     * @return list<string>
     */
    private function refusedOnProfile(bool $canDispatch): array
    {
        $this->actor();

        $host = $this->host();

        $profile = $this->profile([
            'driver' => 'codex',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
            'access' => ['canStartAgents' => $canDispatch],
        ]);

        $this->dispatch(new AddProfileAgentCommand($profile->id, $host->actorId));

        return $this->app->make(RefusedKeyReader::class)->refusedKeysFor($host);
    }
}
