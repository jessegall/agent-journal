<?php

declare(strict_types=1);

namespace Domain\Code\Tests\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use Domain\Chat\ChatDomain;
use Domain\Chat\Tests\Support\OpensChatWindows;
use Domain\Code\Commands\ChooseCodeChat\ChooseCodeChatCommand;
use Domain\Code\Commands\CommentOnCode\CommentOnCodeCommand;
use Domain\Code\Http\Pages\ChatCodePage;
use Domain\Code\Jobs\ReadProjectFiles;
use Domain\Core\Inboxes\Contracts\InboxesApi;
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
    use OpensChatWindows;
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
            ->where('chatPlace.chosen.inboxId', $chat->id)
            ->where('chatPlace.chosen.label', 'Talk')
            ->where('chatPlace.chosen.agentName', $agent->name)
            ->where('chatPlace.sendHref', ReaderActionAddress::of(
                CommentOnCodeCommand::class,
                $project->id,
                ReaderActionAddress::QUIET,
            ))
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
            ->where('place.quoteSource', "chat={$chat->id}")
            ->etc());

        $this->get("/chats/{$chat->id}/code/a.ts?folder=project")->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->where('project.filesKey', $project->id)
                ->where('place.address', "{$address}?folder=project")
                ->where('place.folders.1.isShown', true)
                ->where('place.quoteSource', "chat={$chat->id} folder=project")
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

    public function test_the_chat_it_was_opened_from_goes_with_it_until_another_is_chosen_there(): void
    {
        $user = $this->actor();
        $project = $this->readyProject();
        $agent = $this->agentWithProjects($project);

        $this->mountedRunOf($agent, 'claude');

        $opened = $this->openInbox('Talk', [$user, $agent]);
        $other = $this->openInbox('Other', [$user]);
        $choose = ReaderActionAddress::of(ChooseCodeChatCommand::class, $project->id);

        $this->post($choose, ['inbox' => $other->id])->assertRedirect();

        $this->get("/chats/{$opened->id}/code")->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('chatPlace.chosen.inboxId', $opened->id)
            ->where('chatPlace.newChatHref', route('chats.new'))
            ->etc());

        $this->get("/chats/{$opened->id}/code?chat=chosen")->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('chatPlace.chosen.inboxId', $other->id)
            ->where('place.address', route('code.chat', [$opened->id, 'chat' => 'chosen']))
            ->where('place.backHref', route('chats.show', $opened->id))
            ->etc());
    }

    public function test_the_editor_brings_a_conversation_only_when_the_tab_asks_and_reads_no_file_for_it(): void
    {
        $user = $this->actor();
        $chat = $this->openInbox('Talk', [$user]);
        $message = $this->domain(InboxesApi::class)->send($chat->id, 'Round this.');

        Queue::fake([ReadProjectFiles::class]);

        $this->get("/chats/{$chat->id}/code?files[]=a.ts")->assertInertia(
            static fn (AssertableInertia $page) => $page->missing('openConversations')->etc(),
        );

        $read = $this->tabValues("openConversations.{$chat->id}");

        $conversation = $read['props']['openConversations'][$chat->id];

        $this->assertSame([$message->id], array_column($conversation['entries']['items'], 'id'));
        $this->assertArrayNotHasKey('project', $read['props']);
        $this->assertArrayNotHasKey('comments', $read['props']);

        Queue::assertNotPushed(ReadProjectFiles::class);
    }

    /**
     * Has each agent work in a copy of its project.
     */
    private function giveCopies(): void
    {
        $this->app->instance(ProjectFileReader::class, new readonly class implements ProjectFileReader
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
            public function hasProgram(): bool
            {
                return false;
            }

            #[Override]
            public function programSignals(): array
            {
                return [];
            }

            #[Override]
            public function fetchProgramAgain(): void {}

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
