<?php

declare(strict_types=1);

namespace Domain\Code\Tests\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\ChatDomain;
use Domain\Code\Http\Pages\ChatCodePage;
use Domain\Code\Jobs\ReadProjectFiles;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Contracts\ProjectFileReader;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Dto\ProjectAnswer;
use Domain\Projects\Dto\ProjectQuestion;
use Domain\Projects\Enums\ProjectReadRefusal;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatCodePage::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatCodePageTest extends EngineTestCase
{
    use SeedsAgentProjects;
    use SeedsInbox;
    use SeedsNativeHosts;

    public function test_a_chat_opens_the_files_of_the_project_its_agent_works_in(): void
    {
        $user = $this->actor();
        $project = $this->readyProject();
        $agent = $this->agentWithProjects($project);

        $this->mountedRunOf($agent, 'claude');

        $chat = $this->openInbox('Talk', [$user, $agent]);

        $this->get("/chats/{$chat->id}/code/web/a.ts")->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('project.id', $project->id)
            ->where('place.address', route('code.chat', $chat->id))
            ->where('project.filesKey', $project->id)
            ->where('place.folders', [])
            ->etc());
    }

    public function test_a_chat_opens_on_the_copy_its_agent_works_in_with_the_folder_of_the_project_beside_it(): void
    {
        $user = $this->actor();
        $project = $this->readyProject();
        $agent = $this->agentWithProjects($project);

        $this->mountedRunOf($agent, 'claude');
        $this->giveCopies();

        $chat = $this->openInbox('Talk', [$user, $agent]);
        $address = route('code.chat', $chat->id);
        $copy = FilesPlace::ofCopy($project->id, $agent->actorId, new Some('ada/work'));

        $this->get("/chats/{$chat->id}/code/a.ts")->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('project.filesKey', $copy->key())
            ->where('project.branch', 'ada/work')
            ->where('place.address', $address)
            ->where('place.folders.0.label', __('code.place.copy_of', ['agent' => $agent->name]))
            ->where('place.folders.0.isShown', true)
            ->where('place.folders.1.label', $project->name)
            ->where('place.folders.1.address', "{$address}?folder=project")
            ->etc());

        $this->get("/chats/{$chat->id}/code/a.ts?folder=project")->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->where('project.filesKey', $project->id)
                ->where('place.address', "{$address}?folder=project")
                ->where('place.folders.1.isShown', true)
                ->etc(),
        );
    }

    public function test_a_chat_the_viewer_finds_nowhere_opens_no_files(): void
    {
        $this->actor();
        $this->giveCopies();

        Queue::fake([ReadProjectFiles::class]);

        $missing = Str::lower((string) Str::ulid());

        $this->withExceptionHandling()->get("/chats/{$missing}/code?files[]=a.ts")->assertNotFound();

        Queue::assertNotPushed(ReadProjectFiles::class);
    }

    /**
     * Has each agent work in a copy of its project.
     */
    private function giveCopies(): void
    {
        $this->app->instance(ProjectFileReader::class, new readonly class() implements ProjectFileReader
        {
            #[Override]
            public function read(FilesPlace $place, ProjectQuestion $question): ProjectAnswer
            {
                return ProjectAnswer::refused(ProjectReadRefusal::Missing);
            }

            #[Override]
            public function folderOf(string $projectId): FilesPlace
            {
                return FilesPlace::ofProject($projectId);
            }

            #[Override]
            public function copyOf(string $projectId, string $agentActorId): Option
            {
                return new Some(FilesPlace::ofCopy($projectId, $agentActorId, new Some('ada/work')));
            }
        });
    }

    public function test_a_chat_without_a_project_opens_with_its_way_back_and_says_there_is_none(): void
    {
        $chat = $this->openInbox('Talk', [$this->actor()]);

        $this->get("/chats/{$chat->id}/code")->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('code/Editor')
            ->where('title', 'Talk')
            ->where('project', null)
            ->where('place.folders', [])
            ->where('place.backHref', route('chats.show', $chat->id))
            ->etc());
    }
}
