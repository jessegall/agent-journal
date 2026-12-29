<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Sessions\Contracts\CurrentRun;
use Domain\Chat\Broadcasts\ChatStepShown;
use Domain\Chat\ChatDomain;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Http\QuestionCard;
use Domain\Questions\Resources\QuestionResource;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(QuestionCard::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class QuestionCardTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsInbox;

    public function test_a_card_far_up_in_an_open_chat_is_sent_again_when_its_question_changes(): void
    {
        $host = $this->host();
        $hostActor = $this->app->make(ActorResolver::class)->actorOf($host->actorId);
        $chat = $this->openInbox('Talk', $this->actor(), $hostActor)->id;
        $hostRunId = $this->workInRun($hostActor, $chat)->id;
        $child = $this->startedChildOf($host, $hostRunId);
        $childRun = $this->observedRunOf($child, $hostRunId);
        $ask = function () use ($childRun): QuestionResource {
            $this->app->make(CurrentRun::class)->enter($childRun);

            return $this->dispatch(new CreateQuestionCommand(CreateQuestionData::new('Which database?', 'Or SQLite.')));
        };
        $answered = $this->asActor($child->actorId, $ask);
        $dropped = $this->asActor($child->actorId, $ask);

        // As many lines as the newest page holds, which leaves the cards above it.
        // Nothing has to answer the lines: they only fill the page.
        Event::fakeFor(function () use ($chat): void {
            for ($line = 0; $line < ChatEntryPager::PAGE_SIZE; $line++) {
                $this->domain(InboxesApi::class)->send($chat, "Line {$line}");
            }
        }, [MessageCreated::class]);

        Event::fake([ChatStepShown::class]);

        $this->change($hostActor, $answered->id, 'reword');
        $this->assertSame('Open', $this->lastBadge());

        $this->change($hostActor, $answered->id, 'answer');
        $this->assertSame('Answered', $this->lastBadge());

        $this->change($hostActor, $dropped->id, 'withdraw');
        $this->assertSame('Withdrawn', $this->lastBadge());

        $this->change($hostActor, $dropped->id, 'delete');
        $this->assertSame('', $this->lastBadge());
    }

    /**
     * What the badge of the card sent last says, empty for a line without a card.
     */
    private function lastBadge(): string
    {
        $entry = Event::dispatched(ChatStepShown::class)->last()[0]->entry->toArray();

        return $entry['card']['badge']['label'] ?? '';
    }

    private function change(Actor $actor, string $questionId, string $change): void
    {
        $command = match ($change) {
            'answer' => new AnswerQuestionCommand($questionId, AnswerQuestionData::new('Postgres')),
            'reword' => new UpdateQuestionCommand($questionId, UpdateQuestionData::new(title: 'Which store?')),
            'withdraw' => new UpdateQuestionCommand(
                $questionId,
                UpdateQuestionData::new(status: QuestionStatus::Withdrawn),
            ),
            'delete' => new DeleteQuestionCommand($questionId),
        };

        $this->asActor($actor, fn () => $this->dispatch($command));
    }
}
