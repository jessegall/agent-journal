<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordOwnerAccess;
use Domain\Core\Agents\Commands\ForceSubagentCleanUp\ForceSubagentCleanUpCommand;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(RecordOwnerAccess::class)]
final class RecordOwnerAccessTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_record_is_changed_by_its_owner_the_agents_above_it_and_those_of_its_user(): void
    {
        $user = $this->actor();
        [$parent, $child] = $this->assignedFamily();

        $this->assertTrue($this->allows($parent, $parent));
        $this->assertTrue($this->allows($parent, $child));
        $this->assertTrue($this->allows($parent, $user));
        $this->assertTrue($this->allows($child, $user));

        $this->assertFalse($this->allows($child, $parent));
        $this->assertFalse($this->allows($this->agentActor(), $parent));
        $this->assertFalse($this->allows($parent, $this->newActor()));
    }

    public function test_what_a_cleaned_up_subagent_left_is_still_for_the_agent_above_it(): void
    {
        $this->actor();

        [$parent, $child] = $this->assignedFamily();

        $this->dispatch(new ForceSubagentCleanUpCommand($child->id));

        $this->assertTrue($this->allows($parent, $child));
    }

    public function test_every_user_changes_every_record_also_one_that_belongs_to_nobody(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $this->assertTrue($this->allows($user, $agent));
        $this->assertTrue($this->allows($user, $this->newActor()));
        $this->assertTrue($this->allowsForOwner($user, new None()));
        $this->assertFalse($this->allowsForOwner($agent, new None()));
    }

    private function allows(Actor $actor, Actor $owner): bool
    {
        return $this->allowsForOwner($actor, new Some($owner->actorId()));
    }

    /**
     * Whether the actor may change a record of the owner.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $ownerId
     */
    private function allowsForOwner(Actor $actor, Option $ownerId): bool
    {
        $record = $this->createStub(RootModel::class);

        $record->method('ownerActorId')->willReturn($ownerId);

        return $this->app->make(RecordOwnerAccess::class)->allowsChange($actor, $record);
    }
}
