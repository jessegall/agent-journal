<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Support\RecordPartReader;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordPartReader::class)]
final class RecordPartReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    public function test_a_page_sends_its_menu_by_reference_and_its_buttons_with_only_the_forms_they_open(): void
    {
        $this->get($this->taskAddress())->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('reader.contextMenu.mark')
            ->where('reader.menu', null)
            ->where('reader.settings', [])
            ->has('recordSettings', 2)
            ->where('recordActions.actions.0.label', 'Start')
            ->where('recordActions.forms', static function ($forms) use ($page): bool {
                $actions = collect($page->toArray()['props']['recordActions']['actions']);
                $opened = $actions->pluck('dialog.key')->filter();

                return $forms->pluck('dialog.key')->diff($opened)->isEmpty();
            }));
    }

    public function test_a_part_that_is_read_again_reads_none_of_the_others(): void
    {
        $address = $this->taskAddress();
        $page = $this->get($address);

        $queries = $this->queriesOn('comments', static function () use ($page): void {
            $page->assertInertia(static fn (AssertableInertia $page) => $page->reloadOnly(
                'recordSettings',
                static fn (AssertableInertia $reload) => $reload
                    ->has('recordSettings', 2)
                    ->missing('recordComments')
                    ->missing('reader'),
            ));
        });

        $this->assertSame([], $queries);
    }

    /**
     * The page of a new task.
     */
    private function taskAddress(): string
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket')));

        return route('tasks.show', $task->id);
    }
}
