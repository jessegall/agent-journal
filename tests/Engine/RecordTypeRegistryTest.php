<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Domains\RootModel;
use App\Engine\Records\Exceptions\RecordNamedByNumber;
use App\Engine\Records\Exceptions\RecordTypeUnknown;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordTypeRegistry::class)]
final class RecordTypeRegistryTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsProfiles;

    public function test_a_listed_root_is_named_by_its_word(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix it', brief: '')));
        $types = $this->app->make(RecordTypeRegistry::class);

        $reference = RecordReference::to(Task::class, $task->id);

        $this->assertSame('task', $types->typeOf($types->findRecord($reference)->get()));
        $this->assertSame(Task::class, $types->classOf('task'));
        $this->assertSame("task:{$task->id}", $reference->toText());
    }

    public function test_records_of_several_types_come_in_the_order_they_are_named_with_one_read_a_type(): void
    {
        $tasks = $this->domain(TasksApi::class);
        $inbox = $this->openInbox('Talk', [$this->actor()]);
        $first = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'First', brief: 'Do it.')));
        $second = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Second', brief: 'Do it.')));

        $references = [
            RecordReference::to(Task::class, $second->id),
            new RecordReference('switched-off', $first->id),
            RecordReference::to(Inbox::class, $inbox->id),
            RecordReference::to(Task::class, '01JAAAAAAAAAAAAAAAAAAAAAAA'),
            RecordReference::to(Task::class, $first->id),
        ];

        DB::enableQueryLog();

        $records = $this->app->make(RecordTypeRegistry::class)->findRecords($references);
        $ids = array_map(static fn (RootModel $record): string => (string) $record->getKey(), $records);

        $this->assertSame([$second->id, $inbox->id, $first->id], $ids);
        $this->assertCount(2, DB::getQueryLog());
    }

    public function test_a_record_is_named_by_its_id_with_its_type_before_it_or_not(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix it', brief: '')));
        $types = $this->app->make(RecordTypeRegistry::class);

        $this->assertSame("task:{$task->id}", $types->referenceOf("task:{$task->id}")->toText());
        $this->assertSame($task->id, $types->idOf(Task::class, "task:{$task->id}"));
        $this->assertSame($task->id, $types->idOf(Task::class, $task->id));
    }

    public function test_a_number_in_place_of_an_id_is_refused(): void
    {
        $types = $this->app->make(RecordTypeRegistry::class);

        $this->assertThrows(fn () => $types->referenceOf('task:7'), RecordNamedByNumber::class);
        $this->assertThrows(fn () => $types->idOf(Task::class, 7), RecordNamedByNumber::class);
        $this->assertThrows(fn () => $types->actorIdOf(17), RecordNamedByNumber::class);
    }

    public function test_a_hidden_profile_is_not_found_by_its_id(): void
    {
        $this->actor();

        $hidden = $this->hiddenProfile('editor');
        $types = $this->app->make(RecordTypeRegistry::class);

        $this->assertTrue($types->findRecord(RecordReference::to(Profile::class, $hidden->id))->isEmpty());
    }

    public function test_only_a_shareable_record_with_a_policy_is_offered_for_sharing(): void
    {
        $types = $this->app->make(RecordTypeRegistry::class);

        $this->assertContains('document', $types->shareableTypes());
        $this->assertNotContains('task', $types->shareableTypes());

        Gate::guessPolicyNamesUsing(static fn (): array => []);

        $this->assertNotContains('document', $this->app->make(RecordTypeRegistry::class)->shareableTypes());
    }

    public function test_an_unknown_word_is_refused(): void
    {
        $this->assertThrows(
            fn () => $this->app->make(RecordTypeRegistry::class)->classOf('nothing'),
            RecordTypeUnknown::class,
        );
    }
}
