<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Contracts\PrivateTurns;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Support\TaskWords;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskWords::class)]
final class TaskWordsTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_task_written_from_a_shared_chat_makes_its_holders_later_turns_shared(): void
    {
        $ada = $this->actor();
        $bob = $this->newActor();
        $agent = $this->agentActor();
        $own = $this->openInbox('Own', $ada, $agent)->id;
        $shared = $this->openInbox('Shared', $ada, $bob, $agent)->id;

        $this->assertTrue($this->isPrivate($ada, $agent, $own));

        $this->workInRun($agent, $shared);
        $create = new CreateTaskCommand(CreateTaskData::new('List', 'List the machines.'));
        $this->asActor($agent, fn (): mixed => $this->dispatch($create));

        $this->assertFalse($this->isPrivate($ada, $agent, $own));
    }

    private function isPrivate(Actor $user, Actor $agent, string $inboxId): bool
    {
        $runId = $this->workInRun($agent, $inboxId)->id;

        return $this->app->make(PrivateTurns::class)->isPrivateTo($user->actorId(), $agent->actorId(), $runId);
    }
}
