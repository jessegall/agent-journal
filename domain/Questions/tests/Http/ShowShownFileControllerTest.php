<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Http;

use Domain\Core\Inboxes\Commands\DeleteUpload\DeleteUploadCommand;
use Domain\Questions\Http\Controllers\ShowShownFileController;
use Domain\Questions\Models\Question;
use Domain\Questions\Tests\Support\SeedsShownQuestions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowShownFileController::class)]
final class ShowShownFileControllerTest extends EngineTestCase
{
    use SeedsShownQuestions;

    public function test_who_sees_the_question_gets_the_picture_until_it_is_deleted(): void
    {
        $picture = $this->picture();
        $question = $this->shownQuestion($picture);
        $address = route('questions.shown', [$question->id, 1, 0]);

        $this->withExceptionHandling();
        $this->get($address)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('questions.shown', [$question->id, 2, 0]))->assertNotFound();

        $this->dispatch(new DeleteUploadCommand($picture->inboxId, $picture->id));

        $this->get($address)->assertNotFound();
    }

    public function test_a_user_who_may_not_see_the_question_gets_nothing(): void
    {
        $question = $this->shownQuestion($this->picture());

        $this->actingAs($this->newActor());
        $this->withExceptionHandling();

        $this->get(route('questions.shown', [$question->id, 1, 0]))->assertNotFound();
    }

    public function test_a_user_who_sees_the_question_but_not_the_chat_of_the_file_gets_nothing(): void
    {
        $picture = $this->picture();
        $asker = $this->current()->actor();
        $other = $this->newActor();
        $talk = $this->openInbox('Talk', [$asker, $other]);
        $this->workInRun($asker, $talk->id);
        $question = $this->shownQuestion($picture);

        $this->actingAs($other);
        $this->withExceptionHandling();

        $this->assertTrue(Question::query()->visibleTo($other)->whereKey($question->id)->exists());
        $this->get(route('questions.shown', [$question->id, 1, 0]))->assertNotFound();
    }
}
