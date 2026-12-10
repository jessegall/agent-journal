<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use App\Notifications\Models\NotificationOccurrence;
use Domain\Questions\Commands\DeliverQuestion\DeliverQuestionCommand;
use Domain\Questions\Tests\Fixtures\QuestionFixtureBuilder;
use Domain\Questions\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A question becomes one notification of its target, and notifying again makes no second one.
 */
#[TestsCommand(DeliverQuestionCommand::class)]
final class DeliverQuestionTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['questions'];

    public function test_the_target_gets_one_notification_of_the_question(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $question = $this->journal->fixtures(QuestionFixtureBuilder::class)
            ->createQuestion('Database', $this->journal->sharedInboxOf('Owner', 'Planner'), 'Planner', 'Owner');

        $this->journal->run(new DeliverQuestionCommand($question->id));
        $this->journal->run(new DeliverQuestionCommand($question->id));

        $this->assertSame(1, NotificationOccurrence::query()->where('target_id', $question->id)->count());
    }
}
