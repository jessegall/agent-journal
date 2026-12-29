<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Mcp;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Mcp\JournalServer;
use Domain\Chat\ChatDomain;
use Domain\Chat\Models\DockItem;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Mcp\Tools\AnswerQuestionTool;
use Domain\Questions\Mcp\Tools\CreateQuestionTool;
use Domain\Questions\Models\Question;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AnswerQuestionTool::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class AnswerOfChildQuestionToolTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsInbox;

    public function test_the_parent_is_told_of_the_question_of_its_child_and_answers_it(): void
    {
        $host = $this->host();
        $hostActor = $this->app->make(ActorResolver::class)->actorOf($host->actorId);
        $chat = $this->openInbox('Talk', $this->actor(), $hostActor);
        $hostRunId = $this->workInRun($hostActor, $chat->id)->id;
        $child = $this->startedChildOf($host, $hostRunId);
        $childRun = $this->observedRunOf($child, $hostRunId);

        $this->asActor($child->actorId, function () use ($childRun): void {
            $this->app->make(CurrentRun::class)->enter($childRun);

            JournalServer::tool(CreateQuestionTool::class, [
                'title' => 'Which database?',
                'context' => 'Or SQLite.',
            ])->assertHasNoErrors();
        });

        $question = Question::query()->sole();

        $this->assertSame(1, DockItem::query()->openIn($chat->id)->count());
        $this->assertStringContainsString($question->id, $this->toldTo($host->actorId));

        $this->asActor($hostActor, static function () use ($question): void {
            JournalServer::tool(AnswerQuestionTool::class, [
                'question' => $question->id,
                'answer' => 'Postgres.',
            ])->assertHasNoErrors();
        });

        $this->assertSame(0, DockItem::query()->openIn($chat->id)->count());
        $this->assertStringContainsString('Postgres.', $this->toldTo($child->actorId));
        $this->assertStringNotContainsString('Which database?', $this->toldTo($host->actorId));

        $answeredBy = __('questions.reader.answered_by', ['name' => $hostActor->name()]);

        $this->get(route('questions.show', $question->id))->assertInertia(
            static fn (AssertableInertia $page) => $page->where('question.answeredBy', $answeredBy),
        );
    }

    private function toldTo(string $actorId): string
    {
        $call = new HookCall('PreToolUse', [], ToolType::Read, toolName: new Some('Read'));

        return $this->dispatch(new ListenHookCommand($actorId, $call))->context->getOrElse('');
    }
}
