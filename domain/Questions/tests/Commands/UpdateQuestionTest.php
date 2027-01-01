<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Enums\QuestionVerdict;
use Domain\Questions\Events\QuestionUpdated;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Question;
use Domain\Questions\Tests\Support\SeedsQuestions;
use Domain\Questions\Tests\Support\SeedsShownQuestions;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateQuestionCommand::class)]
final class UpdateQuestionTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsQuestions;
    use SeedsShownQuestions;

    public function test_the_segments_given_change(): void
    {
        $question = $this->question();

        $this->recordEvents();

        $updated = $this->dispatch(
            new UpdateQuestionCommand($question->id, UpdateQuestionData::new(context: 'SQLite.')),
        );

        $this->assertSame('SQLite.', $updated->context);
        $this->assertRaised(QuestionUpdated::class);
    }

    public function test_the_agent_that_asked_shows_a_new_version_of_what_a_user_refused(): void
    {
        Storage::fake('uploads');

        $user = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->openInbox('Design', [$user, $agent]);
        $picture = $this->pictureIn($chat->id);
        $question = $this->asActor($agent, fn () => $this->shownQuestion($picture));
        $denial = AnswerQuestionData::new('Too dark.', QuestionVerdict::Denied, 1);
        $lighter = ['record' => "upload:{$picture->id}", 'name' => 'Lighter'];
        $title = 'Is this one light enough?';
        $version = UpdateQuestionData::new($title, 'The lid is red.', QuestionStatus::Open, shows: [$lighter]);

        // The agent is not woken by the answer, as that needs a program to run it.
        $this->recordEvents();
        $this->dispatch(new AnswerQuestionCommand($question->id, $denial));
        $this->asActor($agent, fn () => $this->dispatch(new UpdateQuestionCommand($question->id, $version)));

        $shown = Question::query()->findOrFail($question->id);

        $this->assertSame(2, $shown->version);
        $this->assertSame(QuestionStatus::Open, $shown->status);
        $this->assertSame($title, $shown->title);
    }

    public function test_another_agent_cannot_give_a_question_something_to_show(): void
    {
        Storage::fake('uploads');

        $question = $this->question();
        $stranger = $this->agentActor();
        $chat = $this->openInbox('Design', [$this->current()->actor(), $stranger]);
        $picture = $this->pictureIn($chat->id);
        $version = new UpdateQuestionCommand($question->id, UpdateQuestionData::new(shows: [[
            'record' => "upload:{$picture->id}",
            'name' => 'Logo',
        ]]));

        $this->asActor($stranger, fn () => $this->assertThrows(
            fn () => $this->dispatch($version),
            fn (QuestionRefused $refused) => $refused->refusal === 'question.not_yours',
        ));
    }

    public function test_the_words_of_what_is_shown_change_only_with_a_new_version(): void
    {
        $picture = $this->picture();
        $question = $this->shownQuestion($picture);
        $words = new UpdateQuestionCommand($question->id, UpdateQuestionData::new(title: 'Delete the old site?'));

        $this->assertThrows(
            fn () => $this->dispatch($words),
            fn (QuestionRefused $refused) => $refused->refusal === 'question.words_without_version',
        );

        $both = UpdateQuestionData::new(title: 'This one?', shows: [[
            'record' => "upload:{$picture->id}",
            'name' => 'Lighter',
        ]]);

        $this->assertSame('This one?', $this->dispatch(new UpdateQuestionCommand($question->id, $both))->title);
    }

    public function test_a_question_takes_no_more_than_twenty_versions(): void
    {
        $picture = $this->picture();
        $question = $this->shownQuestion($picture);
        $version = new UpdateQuestionCommand($question->id, UpdateQuestionData::new(shows: [[
            'record' => "upload:{$picture->id}",
            'name' => 'Again',
        ]]));

        foreach (range(2, Question::VERSION_LIMIT) as $number) {
            $this->assertSame($number, $this->dispatch($version)->version);
        }

        $this->assertThrows(
            fn () => $this->dispatch($version),
            fn (QuestionRefused $refused) => $refused->refusal === 'question.too_many_versions',
        );
    }

    public function test_the_first_thing_shown_makes_a_new_version(): void
    {
        Storage::fake('uploads');

        $question = $this->question();
        $chat = $this->openInbox('Design', [$this->current()->actor()]);
        $picture = $this->pictureIn($chat->id);
        $shown = UpdateQuestionData::new(title: 'Delete the site?', shows: [[
            'record' => "upload:{$picture->id}",
            'name' => 'Logo',
        ]]);

        $this->assertSame(2, $this->dispatch(new UpdateQuestionCommand($question->id, $shown))->version);

        $late = AnswerQuestionData::new(verdict: QuestionVerdict::Accepted, version: 1);

        $this->assertThrows(
            fn () => $this->dispatch(new AnswerQuestionCommand($question->id, $late)),
            fn (QuestionRefused $refused) => $refused->refusal === 'question.newer_version',
        );
    }

    public function test_an_ended_question_stays_ended(): void
    {
        $question = $this->question();
        $actor = $this->actor()->actorId();

        $this->dispatch(
            new UpdateQuestionCommand($question->id, UpdateQuestionData::fromQuestionStatus(QuestionStatus::Withdrawn)),
        );

        $moved = new UpdateQuestionCommand($question->id, UpdateQuestionData::fromQuestionStatus(QuestionStatus::Open));

        $this->assertThrows(fn () => $this->dispatch($moved), QuestionRefused::class);
    }

    public function test_a_question_is_called_answered_only_with_its_answer(): void
    {
        $question = $this->question();

        $answered = new UpdateQuestionCommand(
            $question->id,
            UpdateQuestionData::fromQuestionStatus(QuestionStatus::Answered),
        );

        $this->assertThrows(
            fn () => $this->dispatch($answered),
            fn (QuestionRefused $refused) => $refused->refusal === 'question.without_answer',
        );
    }

    public function test_a_new_version_opens_a_denied_question_again_and_keeps_the_earlier_one(): void
    {
        $picture = $this->picture();
        $question = $this->shownQuestion($picture);
        $denial = AnswerQuestionData::new('Too dark.', QuestionVerdict::Denied, 1);

        $this->dispatch(new AnswerQuestionCommand($question->id, $denial));

        $version = UpdateQuestionData::new(shows: [[
            'record' => "upload:{$picture->id}",
            'name' => 'Lighter logo',
        ]]);

        $this->dispatch(new UpdateQuestionCommand($question->id, $version));

        $reopened = Question::query()->findOrFail($question->id);

        $this->assertSame(QuestionStatus::Open, $reopened->status);
        $this->assertSame(2, $reopened->version);
        $this->assertTrue($reopened->verdict->isEmpty());
        $this->assertSame('Too dark.', $reopened->earlier_versions->toCollection()->first()->reason->get());
        $this->assertSame('Logo', $reopened->shownAt(1, 0)->get()->name);
        $this->assertSame('Lighter logo', $reopened->shownAt(2, 0)->get()->name);
    }

    public function test_an_accepted_question_takes_no_new_version(): void
    {
        $picture = $this->picture();
        $question = $this->shownQuestion($picture);
        $acceptance = AnswerQuestionData::new(verdict: QuestionVerdict::Accepted, version: 1);

        $this->dispatch(new AnswerQuestionCommand($question->id, $acceptance));

        $version = UpdateQuestionData::new(shows: [[
            'record' => "upload:{$picture->id}",
            'name' => 'Another',
        ]]);

        $this->assertThrows(
            fn () => $this->dispatch(new UpdateQuestionCommand($question->id, $version)),
            fn (QuestionRefused $refused) => $refused->refusal === 'question.not_denied',
        );
    }
}
