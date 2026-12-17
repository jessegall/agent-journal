<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Commands\AssignSubagent\AssignSubagentCommand;
use Domain\Core\Agents\Data\AssignmentData;
use Domain\Core\Agents\Enums\SubagentType;
use Domain\Core\Agents\Events\SubagentAssigned;
use Domain\Core\Agents\Events\SubagentLinked;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Resources\AgentAssignmentResource;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

#[CommandTest(AssignSubagentCommand::class)]
final class AssignSubagentTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string SUBJECT = 'task:7';

    public function test_the_child_records_its_parent_its_kind_and_the_subject_it_was_started_in(): void
    {
        [$parent, $child] = $this->family();

        $this->recordEvents();

        $assignment = $this->assign($parent, $child, 'Read the routes.', None::create());
        $linked = $this->domain(AgentsApi::class)->findOrFail($child->id);

        $this->assertSame([$parent->id, SubagentType::Journal, self::SUBJECT], [
            $linked->parent_id->get(),
            $linked->subagent_type->get(),
            $linked->origin_subject->get(),
        ]);

        $this->assertSame([$parent->actorId, $child->actorId], [$assignment->parentActorId, $assignment->childActorId]);
        $this->assertRaised(SubagentLinked::class, fn (SubagentLinked $event) => $event->parentActorId === $parent->actorId);
        $this->assertRaised(SubagentAssigned::class, fn (SubagentAssigned $event) => $event->actorId === $child->actorId);
    }

    public function test_a_repeated_request_gives_back_the_first_receipt(): void
    {
        [$parent, $child, $keyedChild] = $this->family();

        $first = $this->assign($parent, $child, 'Read the routes.', None::create());
        $again = $this->assign($parent, $child, 'Read the routes.', None::create());
        $keyed = $this->assign($parent, $keyedChild, 'Read the routes.', Some::create('routes'));
        $keyedAgain = $this->assign($parent, $keyedChild, 'Read the routes.', Some::create('routes'));

        $this->assertSame($first->id, $again->id);
        $this->assertSame($keyed->id, $keyedAgain->id);
        $this->assertNotSame($first->id, $keyed->id);
    }

    public function test_a_key_used_again_for_other_work_is_refused(): void
    {
        [$parent, $child] = $this->family();

        $this->assign($parent, $child, 'Read the routes.', Some::create('routes'));

        $this->assertThrows(
            fn () => $this->assign($parent, $child, 'Write the tests.', Some::create('routes')),
            AgentRefused::class,
        );
    }

    public function test_the_receipt_stays_after_both_agents_are_deleted(): void
    {
        [$parent, $child] = $this->family();

        $assignment = $this->assign($parent, $child, 'Read the routes.', None::create());
        $agents = $this->domain(AgentsApi::class);

        $agents->delete($child->id);
        $agents->delete($parent->id);

        $this->assertDatabaseHas('agent_assignments', [
            'id' => $assignment->id,
            'parent_actor_id' => $parent->actorId,
            'child_actor_id' => $child->actorId,
        ]);
    }

    /**
     * A parent agent and two new agents that will be its subagents.
     *
     * @return array{AgentResource, AgentResource, AgentResource}
     */
    private function family(): array
    {
        $accountId = $this->codexAccount('Agents');

        return [
            $this->agentOn($accountId),
            $this->agentOn($accountId),
            $this->agentOn($accountId),
        ];
    }

    /**
     * The receipt of the work the parent gives the child, with the brief as the first message of a new inbox.
     *
     * @param  AgentResource  $parent
     * @param  AgentResource  $child
     * @param  string  $work
     * @param  Option<string>  $key
     * @return AgentAssignmentResource
     */
    private function assign(AgentResource $parent, AgentResource $child, string $work, Option $key): AgentAssignmentResource
    {
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Routes']), [$this->actor()]);
        $message = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => $work]));
        $origin = new RunOrigin('run', $parent->actorId, self::SUBJECT);
        $data = AssignmentData::forRequest($origin, 'Reviewer', 'Routes', $work, 'read', $key);

        return $this->dispatch(new AssignSubagentCommand($parent->actorId, $child->actorId, $inbox->id, $message->id, $data));
    }
}
