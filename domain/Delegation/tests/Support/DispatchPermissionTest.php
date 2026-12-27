<?php

declare(strict_types=1);

namespace Domain\Delegation\Tests\Support;

use App\Engine\Options\Some;
use Domain\Delegation\Support\DispatchPermission;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DispatchPermission::class)]
final class DispatchPermissionTest extends EngineTestCase
{
    use SeedsNativeHosts;
    use SeedsProfiles;

    /**
     * What a profile without child agents of the journal allows.
     */
    private const array WITHOUT_CHILDREN = ['access' => ['canStartAgents' => false]];

    public function test_an_agent_without_a_profile_may_start_one(): void
    {
        $this->actor();

        $this->assertTrue($this->permission()->refusalFor($this->host()->actorId)->isEmpty());
    }

    public function test_a_child_inside_the_program_of_another_is_held_to_the_profile_of_that_one(): void
    {
        $this->actor();

        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));

        $this->assertTrue($this->permission()->refusalFor($child->actorId)->isEmpty());

        $profile = $this->profile(self::WITHOUT_CHILDREN);

        $this->dispatch(new AddProfileAgentCommand($profile->id, $host->actorId));

        $refusal = $this->permission()->refusalFor($child->actorId);

        $this->assertSame(__('profiles.prompts.dispatch_off'), $refusal->get());
    }

    public function test_a_profile_the_journal_keeps_for_itself_holds_its_agent_too(): void
    {
        $this->actor();

        $agentId = $this->host()->actorId;

        $this->hiddenProfile('helper', self::WITHOUT_CHILDREN, new Some($agentId));

        $this->assertTrue($this->permission()->refusalFor($agentId)->isDefined());
    }

    private function permission(): DispatchPermission
    {
        return $this->app->make(DispatchPermission::class);
    }
}
