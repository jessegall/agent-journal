<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Machinery\Seeding;

use App\Bus\Contracts\CommittedListenerFailureReporter;
use App\Bus\Exceptions\CommittedFactListenerFailed;
use App\Records\Commands\LinkRecords\LinkRecordsCommand;
use App\Records\Commands\UnlinkRecords\UnlinkRecordsCommand;
use App\Records\Dtos\RecordPair;
use App\Records\Events\LinkEvent;
use App\Records\Events\LinkRemoved;
use App\Records\Models\Link;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\TestCase;
use Illuminate\Database\DatabaseManager;
use PHPUnit\Framework\AssertionFailedError;
use RuntimeException;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The journal's event window opens after the arrangement, sees each event once by its own type or its group's, lets
 * the listeners run and counts nothing that a rollback took back.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalEventsTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = [
        'links',
        'tasks',
    ];

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    public function test_an_unlink_after_the_window_opens_is_counted_by_its_type_and_by_its_group(): void
    {
        [$first, $second] = $this->linkedTasks();
        $this->journal->observeEvents(LinkEvent::class, LinkRemoved::class);

        $this->journal->run(new UnlinkRecordsCommand(new RecordPair($second, $first)));

        // The link's removal is counted under its own type and under the group it belongs to.
        $this->journal->assertEventCount(LinkRemoved::class, 1)->assertEventCount(LinkEvent::class, 1);
        $this->assertSame(0, Link::query()->count());
    }

    public function test_an_event_is_counted_by_type_and_by_what_the_predicate_accepts(): void
    {
        [$first, $second] = $this->linkedTasks();
        $this->journal->observeEvents(LinkRemoved::class);

        $this->journal->run(new UnlinkRecordsCommand(new RecordPair($second, $first)));

        $this->journal->assertEvent(LinkRemoved::class)
            ->assertEvent(
                LinkRemoved::class,
                fn (LinkRemoved $removed) => $removed->linkId === 'another link',
                count: 0,
            );

        $this->assertThrows(
            fn () => $this->journal->assertEvent(LinkRemoved::class, count: 2),
            AssertionFailedError::class,
        );
    }

    public function test_an_unlink_rolled_back_is_not_seen_and_a_later_one_is(): void
    {
        [$first, $second] = $this->linkedTasks();
        $this->journal->observeEvents(LinkRemoved::class);

        $database = $this->app->make(DatabaseManager::class);

        $rolledBack = fn () => $database->transaction(function () use ($first, $second): void {
            $this->journal->run(new UnlinkRecordsCommand(new RecordPair($second, $first)));

            throw new RuntimeException('rolled back');
        });

        $this->assertThrows($rolledBack, RuntimeException::class);

        $this->journal->assertEventCount(LinkRemoved::class, 0);
        $this->journal->run(new UnlinkRecordsCommand(new RecordPair($second, $first)));
        $this->journal->assertEventCount(LinkRemoved::class, 1);
    }

    public function test_an_expected_committed_listener_failure_is_accepted(): void
    {
        $this->assertSame($this->journal, $this->journal->expectListenerFailure(self::class));
        $recorded = $this->journal->service(CommittedListenerFailureReporter::class);

        $recorded->take(CommittedFactListenerFailed::of(
            LinkRemoved::class,
            self::class,
            new RuntimeException(),
        ));
    }

    /**
     * @return array{RecordIdentity, RecordIdentity}
     */
    private function linkedTasks(): array
    {
        $this->journal->owner();

        $creator = $this->journal->ownerUser();
        $owner = TestProjectFactory::ownerOf($this->journal->ownerUser());
        $first = Task::create(
            'First',
            'One.',
            $creator,
            $owner,
        )->assignmentIdentity();

        $second = Task::create(
            'Second',
            'Two.',
            $this->journal->ownerUser(),
            TestProjectFactory::ownerOf($this->journal->ownerUser()),
        )->assignmentIdentity();

        $this->journal->run(new LinkRecordsCommand(new RecordPair($first, $second)));

        return [
            $first,
            $second,
        ];
    }
}
