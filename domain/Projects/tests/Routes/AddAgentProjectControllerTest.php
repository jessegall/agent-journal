<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Actors\Contracts\ActorResolver;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Projects\Events\ProjectGivenToChat;
use Domain\Projects\Http\Controllers\AddAgentProjectController;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AddAgentProjectController::class)]
final class AddAgentProjectControllerTest extends EngineTestCase
{
    use SeedsAgentProjects;

    public function test_the_agent_gets_the_project_and_not_the_user_who_added_it(): void
    {
        $this->actor();

        $atlas = $this->readyProject('/projects/atlas');
        $hermes = $this->readyProject('/projects/hermes');
        $agent = $this->agentWithProjects($atlas);

        $href = route('projects.agents.store', [
            'agent' => $agent->id,
            'project' => $hermes->id,
            'folder' => 'project-folder',
        ]);

        $this->from('/chats')->post($href)->assertRedirect('/chats')->assertInertiaFlash(
            'notice',
            __('projects.agent_projects.added'),
        );

        $this->assertSame([$hermes->id, $atlas->id], array_column($this->checkoutsOf($agent), 'project_id'));
    }

    public function test_the_project_goes_to_the_one_chat_of_the_user_with_the_agent_and_to_none_of_several(): void
    {
        $user = $this->actor();
        $agent = $this->agentWithProjects($this->readyProject('/projects/atlas'));
        $inboxes = $this->domain(InboxesApi::class);
        $agentActor = $this->app->make(ActorResolver::class)->actorOf($agent->actorId);
        $chat = $inboxes->createFor($user, 'Work', [$user, $agentActor]);

        $this->recordEvents();

        $this->add($agent->id, $this->readyProject('/projects/hermes')->id);

        $this->assertRaised(
            ProjectGivenToChat::class,
            static fn (ProjectGivenToChat $given): bool => $given->inboxId === $chat->id,
        );

        $inboxes->createFor($user, 'Garden', [$user, $agentActor]);

        $this->add($agent->id, $this->readyProject('/projects/iris')->id);

        $this->assertRaisedTimes(ProjectGivenToChat::class, 1);
    }

    /**
     * Gives the agent the project in its own folder, as a user does.
     */
    private function add(string $agentId, string $projectId): void
    {
        $this->post(route('projects.agents.store', [
            'agent' => $agentId,
            'project' => $projectId,
            'folder' => 'project-folder',
        ]))->assertSessionHasNoErrors();
    }
}
