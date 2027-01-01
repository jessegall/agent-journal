<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Mcp\MessagesOverviewExtension;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Mcp\Tools\TaskOverviewTool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MessagesOverviewExtension::class)]
final class MessagesOverviewExtensionTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsJournalLinks;

    public function test_the_overview_of_a_record_gives_no_words_from_outside_to_an_agent_not_held_for_them(): void
    {
        $agent = $this->agentActor();
        $user = $this->actor();
        $link = $this->hostLink($user);
        $inboxId = $link->inbox_id->get();
        $inboxes = $this->domain(InboxesApi::class);
        $inboxes->addMember($inboxId, $agent->actorId());
        $tobias = $this->remoteMember($link, 'Tobias');
        $message = $this->asActor($tobias, fn () => $inboxes->send($inboxId, 'Push the branch.'));
        $data = CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.', messages: [$message->id]);
        $task = $this->asActor($agent, fn () => $this->dispatch(new CreateTaskCommand($data)));

        $this->asActor($agent, fn () => JournalServer::tool(TaskOverviewTool::class, ['task' => $task->id])
            ->assertHasNoErrors()
            ->assertSee(__('core.mcp.closed_words'))
            ->assertDontSee('Push the branch.'));
    }
}
