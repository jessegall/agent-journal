<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Http;

use App\Http\Live\LiveGroup;
use Domain\Core\Inboxes\Events\InboxMemberAdded;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\AddProjectFolderAgent\AddProjectFolderAgentCommand;
use Domain\Projects\Http\ProjectChatsPart;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\AllowsFolderAgents;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectChatsPart::class)]
final class ProjectChatsPartTest extends EngineTestCase
{
    use AllowsFolderAgents;
    use SeedsDockerWriters;
    use SeedsInbox;
    use SeedsTransfers;

    public function test_the_chats_are_those_the_viewer_has_with_the_agents_of_the_project(): void
    {
        $viewer = $this->actor();
        $project = $this->projectWithFolderAgents($viewer);
        $agent = $this->newActor();
        $stranger = $this->newActor();

        $this->asActor($agent, fn () => $this->dispatch(new AddProjectFolderAgentCommand($project->id)));
        $chat = $this->openInbox('Bike shop', $viewer, $agent);

        $this->openInbox('Something else', $viewer, $stranger);
        $this->openInbox('Without the viewer', $agent, $stranger);

        $this->showsSections($project, fn (AssertableInertia $page) => $page
            ->has('sections.chats.rows', 1)
            ->where('sections.chats.rows.0.text', 'Bike shop')
            ->where('sections.chats.rows.0.note', $agent->name())
            ->where('sections.chats.rows.0.href', route('chats.show', $chat->id)));
    }

    public function test_the_page_follows_the_chats_of_the_agents_of_the_project_and_no_others(): void
    {
        $viewer = $this->actor();
        $project = $this->projectWithFolderAgents($viewer);
        $agent = $this->newActor();

        $this->asActor($agent, fn () => $this->dispatch(new AddProjectFolderAgentCommand($project->id)));
        $chat = $this->openInbox('Bike shop', $viewer, $agent);
        $other = $this->openInbox('Something else', $viewer, $this->newActor());

        $page = $this->get("/projects/{$project->id}")->viewData('page');
        $events = $page['liveProps']['sections']['listeners'][0]['events'];

        $this->assertContains(".InboxEvent@inbox:{$chat->id}", $events);
        $this->assertContains(".InboxMembershipEvent@actor:{$agent->actorId()}", $events);

        $this->assertContains(
            "InboxMembershipEvent@actor:{$agent->actorId()}",
            LiveGroup::broadcastNamesOf(new InboxMemberAdded($chat->id, $agent->actorId())),
        );

        $this->assertNotContains(".InboxEvent@inbox:{$other->id}", $events);
        $this->assertNotContains('.InboxEvent', $events);
        $this->assertContains(".ProjectEvent@project:{$project->id}", $events);
        $this->assertContains(".StorageLockEvent@project:{$project->id}", $events);
        $this->assertNotContains('.ProjectEvent', $events);
        $this->assertNotContains('.StorageLockEvent', $events);
    }

    /**
     * Opens the page of the project and checks its sections.
     *
     * @param  Project  $project
     * @param  callable(AssertableInertia): AssertableInertia  $check
     */
    private function showsSections(Project $project, callable $check): void
    {
        $this->get("/projects/{$project->id}")->assertInertia($check);
    }
}
