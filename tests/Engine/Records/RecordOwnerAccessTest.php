<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Records\RecordOwnerAccess;
use Domain\Core\Agents\Commands\ForceAgentCleanUp\ForceAgentCleanUpCommand;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordOwnerAccess::class)]
final class RecordOwnerAccessTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_its_owner_the_agents_above_it_and_those_of_its_user_change_and_decide_about_a_record(): void
    {
        $user = $this->actor();
        [$parent, $child] = $this->assignedFamily();

        foreach ([[$parent, $parent], [$parent, $child], [$parent, $user], [$child, $user]] as [$actor, $owner]) {
            $this->assertTrue($this->allows($actor, $owner));
            $this->assertTrue($this->decides($actor, $owner));
        }

        foreach ([[$this->agentActor(), $parent], [$parent, $this->newActor()]] as [$actor, $owner]) {
            $this->assertFalse($this->allows($actor, $owner));
            $this->assertFalse($this->decides($actor, $owner));
        }
    }

    public function test_an_agent_changes_a_record_of_the_agents_above_it_and_does_not_decide_about_it(): void
    {
        $this->actor();

        [$parent, $child] = $this->assignedFamily();
        $grandchild = $this->childOf($child);

        foreach ([[$child, $parent], [$grandchild, $child], [$grandchild, $parent]] as [$actor, $owner]) {
            $this->assertTrue($this->allows($actor, $owner));
            $this->assertFalse($this->decides($actor, $owner));
        }

        $this->assertFalse($this->allows($this->childOf($parent), $child));
    }

    public function test_what_a_cleaned_up_child_left_is_still_for_the_agent_above_it(): void
    {
        $this->actor();

        [$parent, $child] = $this->assignedFamily();

        $this->dispatch(new ForceAgentCleanUpCommand($child->id));

        $this->assertTrue($this->allows($parent, $child));
    }

    public function test_every_user_changes_every_record_also_one_that_belongs_to_nobody(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $this->assertTrue($this->allows($user, $agent));
        $this->assertTrue($this->allows($user, $this->newActor()));
        $this->assertTrue($this->access()->allowsChange($user));
        $this->assertFalse($this->access()->allowsChange($agent));
    }

    private function allows(Actor $actor, Actor $owner): bool
    {
        return $this->access()->allowsChange($actor, new Some($owner->actorId()));
    }

    private function decides(Actor $actor, Actor $owner): bool
    {
        return $this->access()->decidesAbout($actor, new Some($owner->actorId()));
    }

    private function access(): RecordOwnerAccess
    {
        return $this->app->make(RecordOwnerAccess::class);
    }
}
