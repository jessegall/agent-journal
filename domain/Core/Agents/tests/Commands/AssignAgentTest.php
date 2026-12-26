<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Enums\AgentStartType;
use Domain\Core\Agents\Enums\WorkMessageType;
use Domain\Core\Agents\Events\AgentAssigned;
use Domain\Core\Agents\Events\AgentLinked;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\WorkMessage;
use Domain\Core\Agents\Resources\AgentAssignmentResource;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\WorkMessageContents;
use Domain\Core\Agents\WorkMessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(AssignAgentCommand::class)]
final class AssignAgentTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    private const string SUBJECT = 'task:7';

    public function test_the_child_records_its_parent_its_kind_and_the_subject_it_was_started_in(): void
    {
        [$parent, $child] = $this->family();

        $this->recordEvents();

        $assignment = $this->assign($parent, $child, 'Read the routes.');
        $linked = $this->domain(AgentsApi::class)->findOrFailById($child->id);

        $this->assertSame([$parent->id, AgentStartType::Journal, self::SUBJECT], [
            $linked->parentId->get(),
            $linked->startType->get(),
            $linked->originSubject->get(),
        ]);

        $this->assertSame([$parent->actorId, $child->actorId], [$assignment->parentActorId, $assignment->childActorId]);

        $this->assertRaised(
            AgentLinked::class,
            fn (AgentLinked $event) => $event->parentActorId === $parent->actorId,
        );

        $this->assertRaised(
            AgentAssigned::class,
            fn (AgentAssigned $event) => $event->actorId === $child->actorId,
        );
    }

    public function test_the_brief_of_the_work_is_the_job(): void
    {
        [$parent, $child] = $this->family();

        $this->assign($parent, $child, 'Read the routes.');

        $job = WorkMessage::query()->sole();

        $this->assertSame([WorkMessageType::Job, $child->id], [$job->type, $job->agent_id]);

        $contents = $this->domain(AgentsApi::class)->findWorkMessages(
            WorkMessageFilters::all()->only([$job->id]),
            $this->app->make(WorkMessageContents::class),
        );

        $this->assertSame('Read the routes.', $contents[$job->id]->text->get());
    }

    public function test_a_repeated_request_gives_back_the_first_receipt(): void
    {
        [$parent, $child, $secondChild] = $this->family();

        $first = $this->assign($parent, $child, 'Read the routes.');
        $again = $this->assign($parent, $child, 'Read the routes.');
        $other = $this->assign($parent, $secondChild, 'Read the routes.', request: 'other');

        $this->assertSame($first->id, $again->id);
        $this->assertNotSame($first->id, $other->id);
    }

    public function test_a_request_made_again_for_other_work_is_refused(): void
    {
        [$parent, $child] = $this->family();

        $this->assign($parent, $child, 'Read the routes.');

        $this->assertThrows(
            fn () => $this->assign($parent, $child, 'Write the tests.'),
            AgentRefused::class,
        );
    }

    public function test_the_receipt_stays_after_both_agents_are_deleted(): void
    {
        [$parent, $child] = $this->family();

        $assignment = $this->assign($parent, $child, 'Read the routes.');
        $agents = $this->domain(AgentsApi::class);

        $this->dispatch(new DeleteAgentCommand($child->id, DeleteAgentData::new()));
        $this->dispatch(new DeleteAgentCommand($parent->id, DeleteAgentData::new()));

        $this->assertDatabaseHas('agent_assignments', [
            'id' => $assignment->id,
            'parent_actor_id' => $parent->actorId,
            'child_actor_id' => $child->actorId,
        ]);
    }

    /**
     * A parent agent and two new agents that will be its child agents.
     *
     * @return array{AgentResource, AgentResource, AgentResource}
     */
    private function family(): array
    {
        $accountId = $this->codexAccount('Agents');

        return [$this->agentOn($accountId), $this->agentOn($accountId), $this->agentOn($accountId)];
    }

    /**
     * The receipt of the work the parent gives the child, with the brief as the first message of a new inbox.
     *
     * @param  AgentResource  $parent
     * @param  AgentResource  $child
     * @param  string  $work
     * @param  string  $request  what recognises the request when it is made again
     * @return AgentAssignmentResource
     */
    private function assign(
        AgentResource $parent,
        AgentResource $child,
        string $work,
        string $request = 'routes',
    ): AgentAssignmentResource {
        $inbox = $this->openInbox('Routes', [$this->actor()]);

        $data = AssignmentReceiptData::new(self::SUBJECT, hash('sha256', $request), hash('sha256', $work));

        return $this->dispatch(new AssignAgentCommand($parent->id, $child->id, $inbox->id, $work, $data));
    }
}
