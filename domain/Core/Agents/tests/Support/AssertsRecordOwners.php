<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\CommandTool;
use App\Mcp\JournalServer;
use Closure;
use Laravel\Mcp\Server\Testing\TestResponse;

/**
 * Has agents use a tool on records of others, for the test of each tool that changes a record with an owner.
 */
trait AssertsRecordOwners
{
    use SeedsAssignments;

    /**
     * Allows an agent the tool on its own record, on one of its subagent and on one of its user, and refuses it on every
     * other one with the way to get it. A user may use it on each.
     *
     * @param  class-string<CommandTool>  $tool
     * @param  Closure(): array<string, mixed>  $newArguments  makes a record of who acts and gives what the tool takes
     */
    private function assertOnlyForOwners(string $tool, Closure $newArguments): void
    {
        $user = $this->actor();
        [$parent, $child] = $this->assignedFamily();
        $stranger = $this->agentActor();
        $secondUser = $this->newActor();

        foreach ([[$parent, $parent], [$parent, $child], [$parent, $user], [$user, $stranger]] as [$actor, $owner]) {
            $this->useToolOf($tool, $actor, $this->asActor($owner, $newArguments))->assertHasNoErrors();
        }

        foreach ([[$parent, $stranger], [$child, $parent], [$parent, $secondUser]] as [$actor, $owner]) {
            $this->useToolOf($tool, $actor, $this->asActor($owner, $newArguments))
                ->assertHasErrors([$owner->name(), 'records_hand_over']);
        }
    }

    /**
     * What the tool answers the actor.
     *
     * @param  class-string<CommandTool>  $tool
     * @param  Actor  $actor
     * @param  array<string, mixed>  $arguments
     * @return TestResponse
     */
    private function useToolOf(string $tool, Actor $actor, array $arguments): TestResponse
    {
        return $this->asActor($actor, static fn (): TestResponse => JournalServer::tool($tool, $arguments));
    }
}
