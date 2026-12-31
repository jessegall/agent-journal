<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Policies\ProcessPolicy;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Policies\AgentPolicy;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Support\AgentStopAccess;
use Domain\Core\Agents\Tests\Support\SeedsAgentLines;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentPolicy::class)]
final class AgentPolicyTest extends EngineTestCase
{
    use SeedsAgentLines;

    public function test_an_agent_changes_only_itself_and_the_agents_below_it(): void
    {
        $user = $this->actor();
        $accountId = $this->codexAccount('Line');
        $main = $this->agentOn($accountId);
        $chatId = $this->openInbox('Shop', [$user, $main])->id;

        [$parent, $parentInboxId] = $this->startedBy($main, $accountId, $chatId);
        [$agent, $agentInboxId] = $this->startedBy($parent, $accountId, $parentInboxId);
        [$child, $childInboxId] = $this->startedBy($agent, $accountId, $agentInboxId);
        [$grandchild] = $this->startedBy($child, $accountId, $childInboxId);
        [$sibling] = $this->startedBy($parent, $accountId, $parentInboxId);
        $stranger = $this->agentOn($accountId);

        $this->actor();
        $otherUsers = $this->agentOn($this->codexAccount('Other'));
        $this->actingAs($user);
        $this->current()->actAs($user);

        $expected = [
            'itself' => [$agent, true],
            'its child' => [$child, true],
            'its grandchild' => [$grandchild, true],
            'its parent' => [$parent, false],
            'the one above its parent' => [$main, false],
            'its sibling' => [$sibling, false],
            'a stranger of the same user' => [$stranger, false],
            'an agent of another user' => [$otherUsers, false],
        ];

        foreach ($expected as $who => [$target, $allowed]) {
            $this->assertSame($this->all($allowed), $this->whatMay($agent, $target), "The agent and {$who}");
        }

        foreach ($expected as $who => [$target]) {
            $ofTheUser = $target->id !== $otherUsers->id;

            $this->assertSame($this->all($ofTheUser), $this->whatMay($user, $target), "The user and {$who}");
        }

        $owner = $this->actingOwner();

        $this->assertSame($this->all(true), $this->whatMay($owner, $main));
        $this->assertSame($this->all(true), $this->whatMay($owner, $otherUsers));
    }

    /**
     * Every answer the same.
     *
     * @return array<string, bool>
     */
    private function all(bool $allowed): array
    {
        return array_fill_keys(['delete', 'update', 'dismiss', 'stop its work', 'stop its process'], $allowed);
    }

    /**
     * What the actor may do to the agent.
     *
     * @return array<string, bool>
     */
    private function whatMay(Actor $actor, AgentResource $target): array
    {
        $policy = $this->app->make(AgentPolicy::class);
        $agent = Agent::query()->findOrFail($target->id);
        $process = new Process();
        $process->actor_id = $target->actorId;

        return [
            'delete' => $policy->delete($actor, $agent),
            'update' => $policy->update($actor, $agent),
            'dismiss' => $policy->dismiss($actor, $agent),
            'stop its work' => $this->app->make(AgentStopAccess::class)->allowsActor($actor, $target->actorId),
            'stop its process' => $this->app->make(ProcessPolicy::class)->update($actor, $process),
        ];
    }
}
