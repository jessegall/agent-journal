<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\EventSourceRegistry;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Automation\Data\EventTriggerData;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Chat\Models\DockItem;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Resources\QuestionResource;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(AnswerQuestionCommand::class)]
final class AnswerQuestionTest extends EngineTestCase
{
    use AutomatesChats;
    use RecordsNativeChildren;
    use SeedsInbox;

    public function test_the_answer_ends_the_question(): void
    {
        $question = $this->question();

        $this->recordEvents();

        $answered = $this->dispatch($this->answer($question, ' Postgres. '));

        $this->assertSame([QuestionStatus::Answered, 'Postgres.'], [$answered->status, $answered->answer->get()]);
        $this->assertRaised(QuestionAnswered::class);
        $this->assertDatabaseCount('automation_runs', 0);
    }

    public function test_a_question_that_ended_takes_no_second_answer(): void
    {
        $question = $this->question();

        $this->dispatch($this->answer($question, 'Postgres.'));

        $this->assertThrows(
            fn () => $this->dispatch($this->answer($question, 'SQLite.')),
            fn (QuestionRefused $refused) => $refused->refusal === 'question.ended',
        );
    }

    public function test_an_answer_from_the_old_outbox_has_no_routing_facts(): void
    {
        $type = QuestionAnswered::class;

        $old = serialize((object) [
            'questionId' => 'old',
            'number' => 1,
            'answer' => 'Earlier answer',
        ]);

        $prefix = sprintf('O:%d:"%s":', strlen($type), $type);
        $event = unserialize(str_replace('O:8:"stdClass":', $prefix, $old));
        $sources = $this->app->make(EventSourceRegistry::class);

        $this->assertInstanceOf(QuestionAnswered::class, $event);
        $this->assertFalse(property_exists($event, 'answer'));
        $this->assertSame([], $sources->routesOf($event));
    }

    public function test_an_answer_without_a_word_is_refused(): void
    {
        $question = $this->question();

        $this->assertThrows(fn () => $this->dispatch($this->answer($question, '  ')), ValidationException::class);
    }

    public function test_a_question_of_a_subagent_is_answered_in_the_chat_of_the_user_and_reaches_only_it(): void
    {
        $host = $this->host();
        $hostActor = $this->app->make(ActorResolver::class)->actorOf($host->actorId);
        $chat = $this->openInbox('Talk', $this->actor(), $hostActor);
        $hostRunId = $this->workInRun($hostActor, $chat->id)->id;
        $child = $this->startedChildOf($host, $hostRunId);
        $childRun = $this->observedRunOf($child, $hostRunId);

        $question = $this->asActor($child->actorId, function () use ($childRun): QuestionResource {
            $this->app->make(CurrentRun::class)->enter($childRun);

            return $this->dispatch(new CreateQuestionCommand(CreateQuestionData::new('Which database?', 'Or SQLite.')));
        });

        $this->assertNotSame($chat->id, $question->inboxId->get());
        $this->assertSame(1, DockItem::query()->openIn($chat->id)->count());
        $this->assertSame(0, DockItem::query()->openIn($question->inboxId->get())->count());

        $trigger = new EventTriggerData('questions.answered');
        $rule = $this->sayingOn($trigger, 'Answer received', $chat->id);

        Bus::fake([ReplyToMessage::class]);

        $sources = $this->app->make(EventSourceRegistry::class);
        $answers = [];

        Event::listen(QuestionAnswered::class, static function (QuestionAnswered $event) use (&$answers): void {
            $answers[] = $event;
        });

        $this->dispatch($this->answer($question, 'Postgres.'));

        $this->assertCount(1, $answers);

        $routes = $sources->routesOf($answers[0]);

        $this->assertCount(1, $routes);
        $this->assertSame('', $routes[0]->text);
        $this->assertFalse(property_exists($answers[0], 'answer'));

        $told = fn (string $actorId): string => $this->dispatch(new ListenHookCommand(
            $actorId,
            new HookCall('PreToolUse', [], ToolType::Read, toolName: new Some('Read')),
        ))->context->getOrElse('');

        $this->assertStringNotContainsString('Postgres.', $told($host->actorId));
        $this->assertStringContainsString('Postgres.', $told($child->actorId));
        $this->assertSame(0, DockItem::query()->openIn($chat->id)->count());

        $run = AutomationRun::query()->sole();

        $this->assertSame([$rule->id, 'succeeded'], [$run->automation_id, $run->status->value]);

        $messages = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($chat->id));

        $this->assertSame(['Answer received'], $messages->pluck('body')->all());
    }

    private function answer(QuestionResource $question, string $text): AnswerQuestionCommand
    {
        return new AnswerQuestionCommand($question->id, AnswerQuestionData::new($text));
    }

    private function question(): QuestionResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateQuestionCommand(
                CreateQuestionData::new(title: 'Which database?', context: 'Postgres or SQLite.'),
            ),
        );
    }
}
