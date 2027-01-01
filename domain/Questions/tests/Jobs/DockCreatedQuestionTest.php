<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Live\RecordsChanged;
use Domain\Chat\Enums\ChatEntryType;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Chat\Models\DockItem;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionVerdict;
use Domain\Questions\Jobs\DockCreatedQuestion;
use Domain\Questions\Tests\Support\SeedsChatQuestions;
use Domain\Questions\Tests\Support\SeedsShownQuestions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockCreatedQuestion::class)]
final class DockCreatedQuestionTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsChatQuestions;
    use SeedsInbox;
    use SeedsShownQuestions;

    public function test_the_chat_and_dock_name_the_child_who_asked_with_one_batch_per_read(): void
    {
        $host = $this->host();
        $hostActor = $this->app->make(ActorResolver::class)->actorOf($host->actorId);
        $chat = $this->openInbox('Talk', $this->actor(), $hostActor);
        $hostRun = $this->workInRun($hostActor, $chat->id);
        $hostQuestion = $this->asActor($hostActor, $this->question(...));
        $child = $this->startedChildOf($host, $hostRun->id);
        $childRun = $this->observedRunOf($child, $hostRun->id);

        $this->app->make(CurrentRun::class)->enter($childRun);

        $childQuestion = $this->asActor($child->actorId, $this->question(...));
        $uri = route('chats.show', $chat->id);
        $href = route('agents.show', $child->id);

        $this->get($uri)->assertInertia(static function (AssertableInertia $page) use (
            $hostQuestion,
            $childQuestion,
            $child,
            $href,
        ): void {
            $props = $page->toArray()['props'];

            foreach ([$props['entries']['items'], $props['dock']['items']] as $items) {
                $cards = array_column(array_column($items, 'card'), null, 'label');
                $hostLabel = __('questions.card.from_question.label', ['number' => $hostQuestion->number]);
                $childLabel = __('questions.card.from_question.label', ['number' => $childQuestion->number]);

                self::assertArrayHasKey($hostLabel, $cards);
                self::assertArrayNotHasKey('author', $cards[$hostLabel]);
                self::assertSame($child->name, $cards[$childLabel]['author']['label']);
                self::assertSame($href, $cards[$childLabel]['author']['href']);
                self::assertArrayNotHasKey('authorActorId', $cards[$childLabel]);
            }
        });

        $reads = $this->agentReadsOf($uri);

        $this->play($hostRun->id, 'claude', 'subagent start', childId: 'another-subagent');

        $another = $this->newestChildIn($chat->id);

        $this->assertNotSame($child->id, $another->id);

        $anotherRun = $this->observedRunOf($another, $hostRun->id);

        $this->app->make(CurrentRun::class)->enter($anotherRun);

        $this->asActor($another->actorId, $this->question(...));

        $this->assertGreaterThan(0, $reads);
        $this->assertSame($reads, $this->agentReadsOf($uri));
    }

    public function test_a_question_requested_from_a_chat_shows_there_as_its_card(): void
    {
        $actor = $this->actor();
        $chat = $this->chatOf($actor);

        $question = $this->question();

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.type', ChatEntryType::Card->value)
            ->where('entries.items.0.card.title', $question->title)
            ->where('entries.items.0.card.question.context', $question->context)
            ->where('entries.items.0.card.status', RecordCardStatus::Waiting->value)
            ->where('entries.items.0.card.body.owner', 'Questions')
            ->where(
                'entries.items.0.card.question.answerUrl',
                ReaderActionAddress::of(AnswerQuestionCommand::class, $question->id),
            ));
    }

    public function test_an_open_chat_receives_a_new_waiting_question_on_its_entries_reload(): void
    {
        $chat = $this->chatOf($this->actor());
        $uri = route('chats.show', $chat->id);
        $page = $this->get($uri)->viewData('page');
        $events = $page['liveProps']['newestEntries']['listeners'][0]['events'];
        $signal = 'ChatEvent@'.InboxSubject::of($chat->id);

        Event::fake([RecordsChanged::class]);

        $question = $this->question();

        $this->assertContains('.'.$signal, $events);

        Event::assertDispatched(
            RecordsChanged::class,
            static fn (RecordsChanged $change): bool => $change->group === $signal,
        );

        $this->get($uri)->assertInertia(static fn (AssertableInertia $page) => $page->reloadOnly(
            'newestEntries',
            static fn (AssertableInertia $read) => $read
                ->where('newestEntries.items.0.card.title', $question->title)
                ->where('newestEntries.items.0.card.status', RecordCardStatus::Waiting->value),
        ));
    }

    public function test_a_new_version_of_what_was_denied_comes_back_in_the_dock(): void
    {
        $picture = $this->picture();
        $chat = $this->chatOf($this->current()->actor());
        $question = $this->shownQuestion($picture);
        $denial = AnswerQuestionData::new('Too dark.', QuestionVerdict::Denied, 1);

        $this->assertSame(1, DockItem::query()->openIn($chat->id)->count());
        $this->dispatch(new AnswerQuestionCommand($question->id, $denial));
        $this->assertSame(0, DockItem::query()->openIn($chat->id)->count());

        $lighter = ['record' => "upload:{$picture->id}", 'name' => 'Lighter'];

        $this->dispatch(new UpdateQuestionCommand($question->id, UpdateQuestionData::new(shows: [$lighter])));

        $this->assertTrue(DockItem::query()->openIn($chat->id)->option()->get()->is_waiting);
    }

    public function test_a_question_that_is_deleted_leaves_a_plain_line(): void
    {
        $actor = $this->actor();
        $chat = $this->chatOf($actor);
        $question = $this->question();

        $this->dispatch(new DeleteQuestionCommand($question->id));

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.type', ChatEntryType::Mark->value)
            ->missing('entries.items.0.card'));
    }

    public function test_a_question_shows_only_in_the_chat_of_its_agent(): void
    {
        $actor = $this->actor();

        $this->chatOf($actor);

        $this->question();

        $other = $this->openInbox('Other', [$actor]);

        $this->get("/chats/{$other->id}")->assertInertia(
            fn (AssertableInertia $page) => $page->has('entries.items', 0),
        );
    }

    public function test_a_question_requested_from_no_chat_shows_nowhere(): void
    {
        $actor = $this->actor();
        $other = $this->openInbox('Other', [$actor]);

        $this->question();

        $this->get("/chats/{$other->id}")->assertInertia(
            fn (AssertableInertia $page) => $page->has('entries.items', 0),
        );
    }

    public function test_a_question_waits_as_a_card_only_in_the_chat_of_its_mark(): void
    {
        $actor = $this->actor();
        $chat = $this->chatOf($actor);
        $secondChat = $this->openInbox('Second', [$actor]);

        $this->question();

        $item = DockItem::query()->openIn($chat->id)->option()->get();

        $this->assertTrue($item->is_waiting);
        $this->assertSame(0, DockItem::query()->openIn($secondChat->id)->count());
    }

    public function test_a_question_of_no_chat_is_docked_nowhere(): void
    {
        $actor = $this->actor();
        $other = $this->openInbox('Other', [$actor]);

        $this->question();

        $this->get("/chats/{$other->id}")->assertInertia(fn (AssertableInertia $page) => $page->has('dock.items', 0));
    }

    /**
     * The agent reads made by a chat page.
     */
    private function agentReadsOf(string $uri): int
    {
        DB::flushQueryLog();

        DB::enableQueryLog();

        try {
            $this->get($uri)->assertOk();
        } finally {
            DB::disableQueryLog();
        }

        $reads = array_filter(
            DB::getQueryLog(),
            static fn (array $query): bool => str_contains($query['query'], 'from "agents"'),
        );

        return count($reads);
    }
}
