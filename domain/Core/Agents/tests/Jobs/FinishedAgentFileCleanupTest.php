<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\CleanUp\Contracts\AgentFileStore;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\CleanUp\FinishedAgentReader;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\FinishedAgentFileCleanup;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Illuminate\Support\Facades\Queue;
use Mockery;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FinishedAgentFileCleanup::class)]
final class FinishedAgentFileCleanupTest extends EngineTestCase
{
    use SeedsAssignments;

    private const string DELETED_ID = '01jactoraaaaaaaaaaaaaaaaaa';

    public function test_the_files_go_of_an_agent_that_is_cleaned_up_or_deleted(): void
    {
        Queue::fake();

        [$parent, $child] = $this->assignedFamily();
        $actorIds = [$parent->actorId, $child->actorId, self::DELETED_ID];

        $this->assertSame([self::DELETED_ID], $this->finishedAmong($actorIds));

        $this->dismissAfterReport($child);
        $this->assertEqualsCanonicalizing([$child->actorId, self::DELETED_ID], $this->finishedAmong($actorIds));

        $this->dispatch(new UpdateAgentCommand($child->id, UpdateAgentData::new(isKept: true)));
        $this->assertSame([self::DELETED_ID], $this->finishedAmong($actorIds));
    }

    public function test_the_files_of_an_agent_a_user_talks_with_go_only_once_its_chat_is_deleted(): void
    {
        Queue::fake();

        [$parent, , $inboxId] = $this->assignedFamily();

        $this->dispatch(
            new CreateDriverRunCommand(
                $parent->actorId,
                InboxSubject::of($inboxId),
                DriverRun::hashOf('token'),
                StreamJsonDriver::class,
            ),
        );

        $this->travel(90)->days();
        $this->assertSame([], $this->finishedAmong([$parent->actorId]));

        $this->dispatch(new DeleteInboxCommand($inboxId));
        $this->assertSame([$parent->actorId], $this->finishedAmong([$parent->actorId]));
    }

    public function test_one_that_cannot_be_removed_holds_up_none_of_the_others(): void
    {
        $files = Mockery::mock(AgentFileStore::class);

        $files->expects('actorIds')->andReturn([self::DELETED_ID, '01jactorbbbbbbbbbbbbbbbbbb']);
        $files->expects('removeUnused')->twice()->andThrow(new RuntimeException('Not now.'));

        $this->app->instance(AgentFileStore::class, $files);
        $this->app->call([new FinishedAgentFileCleanup(), 'handle']);
    }

    /**
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function finishedAmong(array $actorIds): array
    {
        return $this->app->make(FinishedAgentReader::class)->finishedAmong($actorIds);
    }
}
