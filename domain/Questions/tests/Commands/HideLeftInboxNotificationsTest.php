<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use App\Bus\Enums\CommandEntry;
use App\Notifications\Models\NotificationReceipt;
use Domain\Questions\Commands\HideLeftInboxNotifications\HideLeftInboxNotificationsCommand;
use Domain\Questions\Commands\SubmitQuestion\SubmitQuestionCommand;
use Domain\Questions\Enums\QuestionType;
use Domain\Questions\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestProjectFactory;

/**
 * Once a member leaves an inbox, the journal hides the notifications of the questions asked of them there and counts
 * them; the questions of other inboxes stay notified.
 */
#[TestsCommand(HideLeftInboxNotificationsCommand::class)]
final class HideLeftInboxNotificationsTest extends TestCase
{
    use CommitsHookRecords;

    private const string TRUSTED_ENTRY = 'left inbox';

    private const array TABLES = ['questions'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Planner')->agent('Builder')
            ->sharedInbox('Owner', 'Planner')->sharedInbox('Owner', 'Builder');
    }

    public function test_the_questions_of_the_left_inbox_lose_their_notifications_and_other_inboxes_stay_notified(): void
    {
        $this->postQuestionAs('Planner');
        $this->postQuestionAs('Builder');
        $owner = $this->journal->actorCalled('Owner');

        $hidden = $this->journal->runAtTrustedEntry(
            CommandEntry::EngineCleanup,
            self::TRUSTED_ENTRY,
            new HideLeftInboxNotificationsCommand(
                $owner,
                $this->journal->sharedInboxOf('Owner', 'Planner')->id,
            ),
        )->get();

        $this->assertSame(1, $hidden);
        $notificationReceipt = NotificationReceipt::query()->whereNull('hidden_at')->count();
        $this->assertSame(1, $notificationReceipt);
    }

    private function postQuestionAs(string $agent): void
    {
        $this->journal->actAs($agent)->run(new SubmitQuestionCommand(
            $this->journal->sharedInboxOf('Owner', $agent)->id,
            target: $this->journal->actorCalled('Owner'),
            text: 'Which database?',
            type: QuestionType::Open,
            projectId: TestProjectFactory::local()->id,
        ));
    }
}
