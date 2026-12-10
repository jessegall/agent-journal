<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use App\Access\Exceptions\ActorNotAllowed;
use App\Bus\Exceptions\CommandInputInvalid;
use Domain\Questions\Commands\SubmitQuestion\SubmitQuestionCommand;
use Domain\Questions\Enums\QuestionType;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Question;
use Domain\Questions\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestProjectFactory;

/**
 * A chat member asks another an open question or a choice between options, kept with its asker, target and trimmed
 * options; a blank text, a malformed choice, a chat the asker is not in or a target outside it are refused. A question
 * is of the asker's project.
 */
#[TestsCommand(SubmitQuestionCommand::class)]
final class SubmitQuestionTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['questions'];

    private string $chatId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Planner')->agent('Stranger')->sharedInbox('Owner', 'Planner')->actAs('Planner');
        $this->chatId = $this->journal->sharedInboxOf('Owner', 'Planner')->id;
    }

    public function test_an_open_question_keeps_its_text_asker_and_target(): void
    {
        $text = 'Which database?';
        $questionId = $this->journal->run($this->questionCommand($text, QuestionType::Open))->get()->id;

        $question = Question::query()->findOrFail($questionId);

        $this->assertSame(
            [
                $text,
                QuestionType::Open,
                $this->journal->agentCalled('Planner')->id,
                $this->journal->ownerUser()->id,
            ],
            [$question->text, $question->type, $question->sender_id, $question->target_id],
        );
    }

    public function test_a_choice_keeps_its_options_trimmed(): void
    {
        $questionId = $this->journal->run(
            $this->questionCommand('Which database?', QuestionType::Choice, [' Postgres ', 'SQLite']),
        )->get()->id;

        $this->assertSame(['Postgres', 'SQLite'], Question::query()->findOrFail($questionId)->options);
    }

    public function test_a_blank_text_an_open_question_with_options_and_a_choice_without_two_options_are_refused(): void
    {
        $this->assertThrows(
            fn () => $this->journal->run($this->questionCommand(' ', QuestionType::Open)),
            CommandInputInvalid::class,
            'text:',
        );

        $this->assertThrows(
            fn () => $this->journal->run($this->questionCommand('Which?', QuestionType::Open, ['A', 'B'])),
            QuestionRefused::class,
            QuestionRefused::openTakesNoOptions()->getMessage(),
        );

        foreach ([
            ['A'],
            [
                'A',
                'A',
            ],
            [
                'A',
                ' ',
            ],
        ] as $options) {
            $this->assertThrows(
                fn () => $this->journal->run($this->questionCommand('Which?', QuestionType::Choice, $options)),
                QuestionRefused::class,
                QuestionRefused::choiceNeedsOptions()->getMessage(),
            );
        }

        $question = Question::query()->count();
        $this->assertSame(0, $question);
    }

    public function test_a_chat_the_asker_is_not_in_and_a_target_outside_the_chat_are_refused(): void
    {
        $expectedMessage = QuestionRefused::targetNotInInbox($this->journal->actorCalled('Stranger'))->getMessage();
        $this->assertThrows(
            fn () => $this->journal->run(new SubmitQuestionCommand(
                $this->chatId,
                target: $this->journal->actorCalled('Stranger'),
                text: 'Which?',
                type: QuestionType::Open,
                projectId: TestProjectFactory::local()->id,
            )),
            QuestionRefused::class,
            $expectedMessage,
        );

        $this->journal->actAs('Stranger');

        $this->assertThrows(
            fn () => $this->journal->run($this->questionCommand('Which?', QuestionType::Open)),
            ActorNotAllowed::class,
        );

        $question = Question::query()->count();
        $this->assertSame(0, $question);
    }

    public function test_a_question_requested_by_an_agent_of_one_project_is_missing_under_another(): void
    {
        $this->journal->project('A')->project('B')->agent('Shopper', project: 'A')->sharedInbox('Owner', 'Shopper');
        $projectA = $this->journal->projectCalled('A');

        $questionId = $this->journal->actAs('Shopper')->run(new SubmitQuestionCommand(
            $this->journal->sharedInboxOf('Owner', 'Shopper')->id,
            target: $this->journal->actorCalled('Owner'),
            text: 'Which database?',
            type: QuestionType::Open,
            projectId: $projectA->id,
        ))->get()->id;

        $this->journal->actAs('Owner')->selectProject('B');
        $question = Question::query()->whereKey($questionId)->exists();
        $this->assertFalse($question);
        $this->journal->selectProject('A');
        $this->assertSame($projectA->id, Question::query()->findOrFail($questionId)->project_id);
    }

    /**
     * @param  list<string>  $options
     */
    private function questionCommand(string $text, QuestionType $type, array $options = []): SubmitQuestionCommand
    {
        $target = $this->journal->actorCalled('Owner');

        return new SubmitQuestionCommand(
            $this->chatId,
            target: $target,
            text: $text,
            type: $type,
            projectId: TestProjectFactory::local()->id,
            options: $options,
        );
    }
}
