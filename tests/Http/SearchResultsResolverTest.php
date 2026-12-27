<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\AppContext\Resolvers\SearchResultsResolver;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SearchResultsResolver::class)]
final class SearchResultsResolverTest extends EngineTestCase
{
    use SeedsNotifications;

    public function test_a_partial_reload_finds_records_of_every_domain_with_their_addresses(): void
    {
        $actor = $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: '')));

        $values = CreateUserInstructionData::new('Close every socket', 'Close every socket you open.');

        $this->dispatch(new CreateUserInstructionCommand($values));
        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Write the docs', brief: '')));

        $this->get('/tasks?search=socket')->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('searchResults')
            ->reloadOnly('searchResults', fn (AssertableInertia $reload) => $reload
                ->has('searchResults', 2)
                ->where('searchResults.0.key', "task:{$task->id}")
                ->where('searchResults.0.address', route('tasks.show', $task->id))
                ->where('searchResults.0.contextMenu.mark', "record/task:{$task->id}")
                ->where('searchResults.1.line', __('instructions.status.active'))));
    }

    public function test_no_words_find_nothing(): void
    {
        $this->actor();

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('searchResults', fn (AssertableInertia $reload) => $reload->has('searchResults', 0)));
    }

    public function test_the_notifications_of_others_take_no_place_of_an_visible_one(): void
    {
        $visible = $this->notificationFor($this->actor()->actorId());
        $other = $this->newActor()->actorId();

        foreach (range(1, 20) as $ignored) {
            $this->notificationFor($other);
        }

        $this->get('/tasks?search=worker')->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('searchResults', fn (AssertableInertia $reload) => $reload
                ->has('searchResults', 1)
                ->where('searchResults.0.key', "notification:{$visible->id}")));
    }
}
