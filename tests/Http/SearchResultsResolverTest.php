<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Enums\Icon;
use App\Http\AppContext\Resolvers\SearchResultsResolver;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Illuminate\Support\Collection;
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

    public function test_a_result_shows_plain_words_and_its_status_as_the_screens_name_it(): void
    {
        $this->actor();

        $memory = $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new('**Close** the `socket` first', 5)));
        $question = $this->dispatch(new CreateQuestionCommand(
            CreateQuestionData::new('Which **socket**?', 'Two are open.'),
        ));

        // The numbers go on where another test of the same program stopped.
        $memoryTitle = "#{$memory->number} Close the socket first";
        $questionTitle = "#{$question->number} Which socket?";

        $this->get('/tasks?search=socket')->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('searchResults', fn (AssertableInertia $reload) => $reload
                ->where('searchResults', static function (Collection $results) use ($memoryTitle, $questionTitle): bool {
                    $lines = $results->pluck('line', 'title');

                    return $lines->has($memoryTitle)
                        && $lines[$memoryTitle] === null
                        && $lines[$questionTitle] === QuestionStatus::Open->label();
                })));
    }

    public function test_each_result_says_what_it_is_and_a_chat_found_by_its_message_says_message(): void
    {
        $actorId = $this->actor()->actorId();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Cobalt task', brief: '')));
        $room = $this->dispatch(new CreateInboxCommand(CreateInboxData::new('Cobalt room'), [$actorId]));
        $team = $this->dispatch(new CreateInboxCommand(CreateInboxData::new('Team'), [$actorId]));
        $this->dispatch(new CreateMessageCommand($team->id, CreateMessageData::new('Cobalt update.')));

        $this->get('/tasks?search=cobalt')->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('searchResults', fn (AssertableInertia $reload) => $reload
                ->where('searchResults', static function (Collection $results) use ($task, $room, $team): bool {
                    $sorts = $results->pluck('sort', 'key');
                    $icons = $results->pluck('icon', 'key');

                    return $sorts["task:{$task->id}"] === __('tasks.search.task')
                        && $icons["task:{$task->id}"] === Icon::Todos->value
                        && $sorts["inbox:{$room->id}"] === __('inboxes.search.chat')
                        && $sorts["inbox:{$team->id}"] === __('inboxes.search.message');
                })));
    }

    public function test_every_record_a_search_finds_says_what_it_is(): void
    {
        $searched = $this->app->make(Journal::class)->models()->withAttribute(Searchable::class)->all();
        $silent = array_filter($searched, static fn (JournalClass $model): bool => ! $model->hasAttribute(FoundAs::class));

        $this->assertNotEmpty($searched);
        $this->assertSame([], array_column($silent, 'name'));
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
