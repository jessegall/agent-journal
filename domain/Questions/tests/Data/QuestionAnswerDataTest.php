<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Data;

use Domain\Core\Inboxes\Commands\DeleteUpload\DeleteUploadCommand;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\QuestionAnswerData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionVerdict;
use Domain\Questions\Models\Question;
use Domain\Questions\Tests\Support\SeedsShownQuestions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(QuestionAnswerData::class)]
final class QuestionAnswerDataTest extends EngineTestCase
{
    use SeedsShownQuestions;

    public function test_a_shown_picture_has_its_address_until_it_is_gone(): void
    {
        $picture = $this->picture();
        $question = $this->shownQuestion($picture);

        $shown = QuestionAnswerData::from(Question::query()->findOrFail($question->id))->shows[0];

        $this->assertSame(route('questions.shown', [$question->id, 1, 0]), $shown->href->get());

        $this->dispatch(new DeleteUploadCommand($picture->inboxId, $picture->id));

        $gone = QuestionAnswerData::from(Question::query()->findOrFail($question->id))->shows[0];

        $this->assertTrue($gone->href->isEmpty());
    }

    public function test_a_denial_gives_the_reason_as_its_answer(): void
    {
        $question = $this->shownQuestion($this->picture());
        $denial = AnswerQuestionData::new('Too dark.', QuestionVerdict::Denied, 1);

        $this->dispatch(new AnswerQuestionCommand($question->id, $denial));

        $data = QuestionAnswerData::from(Question::query()->findOrFail($question->id));

        $this->assertTrue($data->isJudged);
        $this->assertSame('Too dark.', $data->answer->get());
        $this->assertTrue($data->answeredBy->isDefined());
    }

    public function test_an_acceptance_says_who_gave_it(): void
    {
        $question = $this->shownQuestion($this->picture());
        $accept = AnswerQuestionData::new(verdict: QuestionVerdict::Accepted, version: 1);

        $this->dispatch(new AnswerQuestionCommand($question->id, $accept));

        $data = QuestionAnswerData::from(Question::query()->findOrFail($question->id));

        $this->assertTrue($data->answeredBy->isDefined());
    }

    public function test_an_earlier_version_keeps_its_picture_and_reason(): void
    {
        $picture = $this->picture();
        $question = $this->shownQuestion($picture);
        $denial = AnswerQuestionData::new('Too dark.', QuestionVerdict::Denied, 1);
        $version = UpdateQuestionData::new(shows: [[
            'record' => "upload:{$picture->id}",
            'name' => 'Lighter',
        ]]);

        $this->dispatch(new AnswerQuestionCommand($question->id, $denial));
        $this->dispatch(new UpdateQuestionCommand($question->id, $version));

        $earlier = QuestionAnswerData::from(Question::query()->findOrFail($question->id))->earlier[0];

        $this->assertSame('Version 1 · Denied', $earlier->label);
        $this->assertSame('Too dark.', $earlier->reason->get());
        $this->assertSame(route('questions.shown', [$question->id, 1, 0]), $earlier->shows[0]->href->get());
    }
}
