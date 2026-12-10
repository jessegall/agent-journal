<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use Domain\Questions\Commands\RecordQuestionAnswerNotice\RecordQuestionAnswerNoticeCommand;
use Domain\Questions\Models\QuestionAnswerNotice;
use Domain\Questions\Tests\Fixtures\QuestionFixtureBuilder;
use Domain\Questions\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * An answer to an agent's question keeps a notice for that agent; an answer to a user's question keeps none.
 */
#[TestsCommand(RecordQuestionAnswerNoticeCommand::class)]
final class RecordQuestionAnswerNoticeTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['questions'];

    public function test_an_asking_agent_gets_a_notice_and_an_asking_user_none(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Planner');
        $fixtures = $this->journal->fixtures(QuestionFixtureBuilder::class);
        $ofAgent = $fixtures->createQuestion('Database', $inbox, 'Planner', 'Owner');
        $ofUser = $fixtures->createQuestion('Port', $inbox, 'Owner', 'Planner');

        $this->journal->run(new RecordQuestionAnswerNoticeCommand($ofAgent->id));
        $this->journal->run(new RecordQuestionAnswerNoticeCommand($ofUser->id));

        $this->assertSame(1, QuestionAnswerNotice::query()->where('question_id', $ofAgent->id)->count());
        $this->assertSame(0, QuestionAnswerNotice::query()->where('question_id', $ofUser->id)->count());
    }
}
