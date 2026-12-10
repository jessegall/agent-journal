<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands\Records;

use App\Records\Commands\LinkRecords\LinkRecordsCommand;
use App\Records\Commands\UnlinkRecords\UnlinkRecordsCommand;
use App\Records\Dtos\RecordPair;
use App\Records\Models\Link;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksDomain;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TestProjectFactory;
use Tests\Deprecated\TestCase;

/**
 * A reader takes away the link between two records, named either way round, and both records stay.
 */
#[TestsCommand(UnlinkRecordsCommand::class)]
final class UnlinkRecordsTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'links',
        'tasks',
    ];

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    public function test_the_link_goes_whichever_way_round_it_is_named_and_both_records_stay(): void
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

        $this->journal->run(new UnlinkRecordsCommand(new RecordPair($second, $first)));

        $this->assertSame([0, 2], [Link::query()->count(), Task::query()->count()]);
    }
}
