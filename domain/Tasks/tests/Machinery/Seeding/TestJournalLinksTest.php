<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Machinery\Seeding;

use App\Records\Commands\LinkRecords\LinkRecordsCommand;
use App\Records\Dtos\RecordPair;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The journal asserts links by their two records either way round: a link made twice, once the other way, is one, and
 * a link to a third record is left alone.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalLinksTest extends TestCase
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

    public function test_a_link_made_twice_either_way_is_one_and_another_stays(): void
    {
        $this->journal->owner();

        $creator = $this->journal->ownerUser();
        $owner = TestProjectFactory::ownerOf($this->journal->ownerUser());
        $first = Task::create(
            'First',
            'One.',
            $creator,
            $owner,
        );

        $second = Task::create(
            'Second',
            'Two.',
            $this->journal->ownerUser(),
            TestProjectFactory::ownerOf($this->journal->ownerUser()),
        );

        $third = Task::create(
            'Third',
            'Three.',
            $this->journal->ownerUser(),
            TestProjectFactory::ownerOf($this->journal->ownerUser()),
        );

        $this->journal->run(new LinkRecordsCommand(new RecordPair($first->assignmentIdentity(), $second->assignmentIdentity())));
        $this->journal->run(new LinkRecordsCommand(new RecordPair($second->assignmentIdentity(), $first->assignmentIdentity())));
        $this->journal->run(new LinkRecordsCommand(new RecordPair($first->assignmentIdentity(), $third->assignmentIdentity())));

        $this->journal->assertLinked($second, $first)->assertLinked($first, $third)->assertLinkCount(2, $first);
        $this->journal->assertUnlinked($second, $third);
    }
}
