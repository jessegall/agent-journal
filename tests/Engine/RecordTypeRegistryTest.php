<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Options\Some;
use App\Engine\Records\Exceptions\RecordNumberUnknown;
use App\Engine\Records\Exceptions\RecordTypeUnknown;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Commands\CreateHiddenProfile\CreateHiddenProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Models\Profile;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksApi;

#[EngineTest(RecordTypeRegistry::class)]
final class RecordTypeRegistryTest extends EngineTestCase
{
    public function test_a_listed_root_is_named_by_its_word(): void
    {
        $this->actor();

        $task = $this->domain(TasksApi::class)->create(title: 'Fix it', brief: new Some(''));
        $types = $this->app->make(RecordTypeRegistry::class);

        $reference = RecordReference::to(Task::class, $task->id);

        $this->assertSame('task', $types->typeOf($types->findRecord($reference)->get()));
        $this->assertSame(Task::class, $types->classOf('task'));
        $this->assertSame("task:{$task->id}", $reference->toText());
    }

    public function test_a_record_is_found_by_its_number_and_by_its_id(): void
    {
        $this->actor();

        $task = $this->domain(TasksApi::class)->create(title: 'Fix it', brief: new Some(''));
        $types = $this->app->make(RecordTypeRegistry::class);

        $this->assertSame("task:{$task->id}", $types->referenceOf("task:{$task->number}")->toText());
        $this->assertSame("task:{$task->id}", $types->referenceOf("task:{$task->id}")->toText());
    }

    public function test_a_number_nobody_has_and_a_type_without_numbers_are_refused(): void
    {
        $types = $this->app->make(RecordTypeRegistry::class);

        $this->assertThrows(fn () => $types->referenceOf('task:9999999'), RecordNumberUnknown::class);
        $this->assertThrows(fn () => $types->referenceOf('inbox:1'), RecordNumberUnknown::class);
    }

    public function test_a_hidden_profile_is_found_neither_by_its_id_nor_by_its_number(): void
    {
        $this->actor();

        $data = CreateProfileData::from([
            'name' => 'Editor',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Edit the script.',
        ]);

        $hidden = $this->dispatch(new CreateHiddenProfileCommand('editor', $data));
        $types = $this->app->make(RecordTypeRegistry::class);

        $this->assertTrue($types->findRecord(RecordReference::to(Profile::class, $hidden->id))->isEmpty());
        $this->assertThrows(fn () => $types->referenceOf("profile:{$hidden->number}"), RecordNumberUnknown::class);
    }

    public function test_an_unknown_word_is_refused(): void
    {
        $this->assertThrows(
            fn () => $this->app->make(RecordTypeRegistry::class)->classOf('nothing'),
            RecordTypeUnknown::class,
        );
    }
}
