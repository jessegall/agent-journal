<?php

declare(strict_types=1);

namespace Tests\Tasks;

use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Http\Pages\TaskShowPage;
use Domain\Tasks\Resources\TaskResource;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskShowPage::class)]
final class TaskOfClosedTerminalTest extends EngineTestCase
{
    use SeedsAssignments;
    use StartsTerminalChats;

    public function test_an_open_task_of_an_agent_whose_terminal_is_closed_says_that_it_waits(): void
    {
        Bus::fake();

        $chat = TerminalChat::query()->forRun($this->startedChat()->id)->firstOrFail();
        $task = $this->task('Fix the socket', $chat->agent_actor_id, 'none');
        $address = route('tasks.show', $task->id);

        $this->dispatch(new RecordActorPresenceCommand($chat->agent_actor_id));

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page->missing('recordAdditions.subtitle'));

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('recordAdditions.subtitle', __('tasks.holder.waits_for_terminal')));
    }

    /**
     * @param  string  $title
     * @param  string  $holder
     * @param  string  $project
     * @return TaskResource
     */
    private function task(string $title, string $holder, string $project): TaskResource
    {
        $data = CreateTaskData::new(title: $title, holder: $holder, project: $project);

        return $this->dispatch(new CreateTaskCommand($data));
    }
}
