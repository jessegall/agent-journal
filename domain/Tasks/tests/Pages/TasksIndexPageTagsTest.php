<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tags\Commands\TagRecords\TagRecordsCommand;
use Domain\Tags\Data\TagRecordsData;
use Domain\Tags\TagsDomain;
use Domain\Tasks\Http\Pages\TasksIndexPage;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(TagsDomain::class)]
#[TestSubject(TasksIndexPage::class)]
final class TasksIndexPageTagsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsInbox;
    use SeedsTasks;

    public function test_every_row_shows_its_facts_with_the_tags_of_the_page_read_together(): void
    {
        $this->actor();

        $tagged = $this->task();
        $plain = $this->task();
        $records = [RecordReference::to(Task::class, $tagged->id)->toText()];
        $this->dispatch(new TagRecordsCommand(TagRecordsData::new($records, ['update 47', 'update 48'], isNew: true)));

        $queries = $this->queriesOn('tagged_records', fn () => $this->get('/tasks')->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('results.items.0.key', $plain->id)
                ->where('results.items.0.facts.priority.label', 'Normal')
                ->where('results.items.0.facts.badges', [])
                ->where('results.items.1.facts.badges.0.label', 'update 47')
                ->where('results.items.1.facts.badges.0.colour', 'teal')
                ->where('results.items.1.facts.badges.1.colour', 'green'),
        ));

        $readingTags = array_filter($queries, static fn (string $sql): bool => str_contains($sql, '"tagged"."record_id"'));

        $this->assertCount(1, $readingTags);
    }
}
