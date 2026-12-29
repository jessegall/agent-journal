<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\EventSourceRegistry;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Data\EventTriggerData;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Chat\ChatDomain;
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
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Resources\QuestionResource;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(AnswerQuestionCommand::class)]
#[RequiresOptionalDomain(AutomationDomain::class)]
final class AnswerOfChildQuestionTest extends EngineTestCase
{
    use AutomatesChats;
    use RecordsNativeChildren;
    use SeedsInbox;

    public function test_a_question_of_a_child_is_answered_in_the_chat_of_the_user_and_its_parent_hears_one_line(): void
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

        $this->assertStringContainsString("was answered by {$this->current()->actor()->name()}: Postgres.", $told($host->actorId));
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
}
