<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\Http\Pages\ChatSubagentPage;
use Domain\Chat\Http\Pages\ChatSubagentsPage;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Enums\SubagentStatus;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ChatSubagentPage::class)]
final class ChatSubagentPageTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsToolCalls;

    public function test_a_running_child_shows_its_work_what_it_does_now_and_the_files_it_changed(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent launch');
        $this->play($runId, 'claude', 'subagent start');
        $this->play($runId, 'claude', 'subagent tool call');

        $this->writeFile($runId, self::RUN_FOLDER.'/routes.php');

        $child = $this->newestSubagentIn($chatId);

        $this->open($chatId, $child)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.panel.openKey', ChildScreen::of(ChatSubagentsPage::class)->key)
            ->where('layout.panel.backHref', route('chats.subagents', ['inbox' => $chatId]))
            ->where('subagent.reader.title', self::RECORDED_TITLE)
            ->where('subagent.reader.state.label', SubagentStatus::Running->label())
            ->where('subagent.reader.leadingSection.title', __('chat.pages.subagents.now.title'))
            ->missing('subagent.reader.bodyHtml')
            ->where('subagent.work', self::RECORDED_WORK)
            ->has('subagent.files', 1)
            ->where('subagent.files.0.path', 'routes.php')
            ->has('subagent.activity', 2)
            ->where('subagent.activity.1.line', '/redacted/notes.txt')
            ->where('subagent.agentHref', route('agents.show', $child->id)));
    }

    public function test_a_file_in_the_worktree_of_the_child_goes_by_its_path_from_there(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent start');

        $this->writeFile($runId, self::RUN_FOLDER.'/.claude/worktrees/agent-redacted/domain/Chat/x.vue');

        $this->open($chatId, $this->newestSubagentIn($chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subagent.files.0.path', 'domain/Chat/x.vue')
            ->where('subagent.activity.0.line', 'domain/Chat/x.vue'));
    }

    public function test_a_finished_child_shows_what_it_wrote_as_its_result(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent start');
        $this->play($runId, 'claude', 'subagent stop');

        $this->open($chatId, $this->newestSubagentIn($chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subagent.reader.state.label', SubagentStatus::Finished->label())
            ->where('subagent.reader.bodyTitle', __('chat.pages.subagents.result'))
            ->where('subagent.reader.bodyHtml', SafeMarkdown::htmlOf('two'))
            ->missing('subagent.reader.leadingSection')
            ->has('subagent.files', 0));
    }

    public function test_an_interrupted_child_says_why_it_has_no_result(): void
    {
        [$chatId, $runId] = $this->hostInChat();

        $this->play($runId, 'claude', 'subagent start');

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->open($chatId, $this->newestSubagentIn($chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('subagent.reader.state.label', SubagentStatus::Interrupted->label())
            ->where('subagent.reader.leadingSection.title', __('chat.pages.subagents.interrupted_title')));
    }

    public function test_a_subagent_of_another_chat_opens_the_chat_alone(): void
    {
        [$chatId, $runId] = $this->hostInChat();
        $other = $this->domain(InboxesApi::class)->create(label: 'Other', members: [$this->actor()]);

        $this->play($runId, 'claude', 'subagent start');
        $this->withExceptionHandling();

        $this->open($other->id, $this->newestSubagentIn($chatId))->assertRedirect(route('chats.show', $other->id));
    }

    /**
     * Opens the subagent beside the chat.
     *
     * @param  string  $chatId
     * @param  AgentResource  $child
     * @return TestResponse<Response>
     */
    private function open(string $chatId, AgentResource $child): TestResponse
    {
        return $this->get(route('chats.subagents.show', [
            'inbox' => $chatId,
            'record' => $child->id,
        ]));
    }

    /**
     * A chat of the signed-in user and a host agent, with a run of the host's driver about the chat.
     *
     * @return array{string, string}
     */
    private function hostInChat(): array
    {
        $actor = $this->actor();
        $host = $this->host();
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor, $host]);

        return [$chat->id, $this->startChatRun($host, $chat->id, driver: TerminalDriver::class)];
    }
}
