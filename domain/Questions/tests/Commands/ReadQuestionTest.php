<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\ReadQuestion\ReadQuestionCommand;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionAnswerNoticeResolver;
use Domain\Questions\Tests\Fixtures\QuestionFixtureBuilder;
use Domain\Questions\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * The asker and the target of a question read it, and only the asker's read of the answered question marks its
 * answer read; anyone else is refused.
 */
#[TestsCommand(ReadQuestionCommand::class)]
final class ReadQuestionTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'questions',
        'question_answer_notices',
        'agent_stacks',
        'shell_receipts',
    ];

    private Question $question;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Planner')->agent('Stranger')->sharedInbox('Owner', 'Planner');

        $this->question = $this->journal->fixtures(QuestionFixtureBuilder::class)
            ->createQuestion('Database', $this->journal->sharedInboxOf('Owner', 'Planner'), 'Planner', 'Owner');
    }

    public function test_the_asker_and_the_target_read_the_question(): void
    {
        $this->assertSame(
            $this->question->text,
            $this->journal->run(new ReadQuestionCommand($this->question->id))->get()->text,
        );

        $this->journal->actAs('Planner');

        $this->assertSame(
            $this->question->text,
            $this->journal->run(new ReadQuestionCommand($this->question->id))->get()->text,
        );
    }

    public function test_only_the_askers_read_of_the_answered_question_marks_the_answer_read(): void
    {
        $this->journal->run(new AnswerQuestionCommand($this->question->id, 'Postgres.'));
        $this->journal->run(new ReadQuestionCommand($this->question->id));

        $this->assertNull(QuestionAnswerNoticeResolver::forQuestion($this->question)->optional()->resolve()->getOrElse(null)?->read_at);

        $this->journal->actAs('Planner');
        $this->journal->run(new ReadQuestionCommand($this->question->id));

        $this->assertNotNull(QuestionAnswerNoticeResolver::forQuestion($this->question)->optional()->resolve()->getOrElse(null)?->read_at);
    }

    public function test_anyone_else_is_refused(): void
    {
        $this->journal->actAs('Stranger');

        $this->assertThrows(
            fn () => $this->journal->run(new ReadQuestionCommand($this->question->id)),
            QuestionRefused::class,
            QuestionRefused::notInvolved($this->question->id)->getMessage(),
        );
    }
}
