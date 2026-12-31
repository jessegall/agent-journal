<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Middleware\HoldExampleChanges;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Models\Task;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HoldExampleChanges::class)]
final class HoldExampleChangesTest extends EngineTestCase
{
    private const array NEW_TASK = [
        'title' => 'Fix the plug',
        'holder' => 'anyone',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->withExceptionHandling();
    }

    public function test_a_change_from_an_example_is_refused_also_one_about_nothing_made_up(): void
    {
        $this->actor();

        $this->post($this->newTaskAddress(), self::NEW_TASK, [HoldExampleChanges::HEADER => '1'])
            ->assertSessionHasErrors('form');

        $this->post($this->newTaskAddress(), self::NEW_TASK, ['Referer' => 'http://localhost/examples/tasks'])
            ->assertSessionHasErrors('form');

        $this->assertSame(0, Task::query()->count());
    }

    public function test_the_same_change_from_the_page_itself_is_made(): void
    {
        $this->actor();

        $this->post($this->newTaskAddress(), self::NEW_TASK, ['Referer' => 'http://localhost/tasks'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Task::query()->count());
    }

    public function test_a_made_up_id_is_refused_wherever_it_stands(): void
    {
        $this->actor();

        $delete = ReaderActionAddress::of(DeleteTaskCommand::class, 'example:sold-out');

        $this->post($delete)->assertSessionHasErrors('form');

        $this->post($this->newTaskAddress(), [
            ...self::NEW_TASK,
            'project' => 'example:web-shop',
        ])->assertSessionHasErrors('form');

        $this->get('/tasks/example:sold-out')->assertNotFound();
        $this->get('/tasks?menuTarget=record/example:sold-out')->assertNotFound();
        $this->assertSame(0, Task::query()->count());
    }

    public function test_words_that_only_speak_of_an_example_pass(): void
    {
        $this->actor();

        $this->post($this->newTaskAddress(), [
            ...self::NEW_TASK,
            'title' => 'Write an example: the plug',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Task::query()->count());
    }

    public function test_signing_out_works_from_an_example(): void
    {
        $this->actor();

        $this->post('/logout', [], [HoldExampleChanges::HEADER => '1'])->assertSessionHasNoErrors();

        $this->assertGuest();
    }

    /**
     * The address that makes a new task.
     */
    private function newTaskAddress(): string
    {
        return ReaderActionAddress::withoutRecord(CreateTaskCommand::class);
    }
}
