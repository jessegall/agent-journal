<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use Domain\Core\Inboxes\Models\Inbox;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\Tests\Support\SeedsShownQuestions;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateQuestionCommand::class)]
final class CreateQuestionTest extends EngineTestCase
{
    use SeedsShownQuestions;

    private const string TITLE = 'Which database?';

    public function test_a_question_gets_the_sequence_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->actorId();

        $first = $this->dispatch(
            new CreateQuestionCommand(CreateQuestionData::new(self::TITLE, 'Postgres or SQLite.')),
        );

        $second = $this->dispatch(
            new CreateQuestionCommand(CreateQuestionData::new(self::TITLE, 'Postgres or SQLite.')),
        );

        $this->assertSame(self::TITLE, $first->title);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(QuestionCreated::class, fn (QuestionCreated $event) => $event->number === $second->number);
    }

    public function test_a_sent_file_a_question_shows_is_kept(): void
    {
        $picture = $this->picture();

        Inbox::query()->findOrFail($picture->inboxId)->getUpload($picture->id)->expireAt(Carbon::now()->addDay());

        $this->shownQuestion($picture);

        $this->assertDatabaseHas('uploads', [
            'id' => $picture->id,
            'expires_at' => null,
        ]);
    }

    public function test_a_blank_title_is_refused(): void
    {
        $this->actor();

        $this->assertThrows(
            fn () => $this->dispatch(new CreateQuestionCommand(CreateQuestionData::new('  ', 'Postgres or SQLite.'))),
            ValidationException::class,
        );

        $this->assertDatabaseCount('questions', 0);
    }
}
