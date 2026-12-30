<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Domain\Chat\Http\Controllers\ReportLostMessageController;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReportLostMessageController::class)]
final class ReportLostMessageControllerTest extends EngineTestCase
{
    use SeedsInbox;

    private const array FACTS = [
        'files' => 1,
        'bytes' => 15_729_304,
        'seconds' => 40,
        'status' => 500,
    ];

    public function test_a_message_that_did_not_arrive_stands_in_the_system_log(): void
    {
        $log = Log::spy();
        $chat = $this->openInbox('Talk', [$this->actor(), $this->newActor()]);

        $this->postJson("/chats/{$chat->id}/lost-messages", self::FACTS)->assertNoContent();

        $log->shouldHaveReceived('warning')->once()->with(Mockery::any(), [
            'chat' => $chat->id,
            ...self::FACTS,
            RecordSystemLogEntryData::COULD_NOT_WORK => true,
        ]);
    }

    public function test_a_message_without_an_answer_is_logged_too(): void
    {
        $log = Log::spy();
        $chat = $this->openInbox('Talk', [$this->actor(), $this->newActor()]);

        $this->postJson("/chats/{$chat->id}/lost-messages", [
            ...self::FACTS,
            'status' => null,
        ])->assertNoContent();

        $facts = [
            'chat' => $chat->id,
            ...self::FACTS,
            'status' => 0,
            RecordSystemLogEntryData::COULD_NOT_WORK => true,
        ];

        $log->shouldHaveReceived('warning')->once()->with(Mockery::any(), $facts);
    }

    public function test_a_user_logs_about_a_chat_they_are_not_in(): void
    {
        $log = Log::spy();

        $this->actor();

        $chat = $this->openInbox('Talk', [$this->newActor(), $this->newActor()]);

        $this->postJson("/chats/{$chat->id}/lost-messages", self::FACTS)->assertNoContent();

        $log->shouldHaveReceived('warning')->once();
    }

    public function test_a_word_in_place_of_a_number_is_refused(): void
    {
        $log = Log::spy();

        $this->withExceptionHandling();

        $chat = $this->openInbox('Talk', [$this->actor(), $this->newActor()]);

        $this->postJson("/chats/{$chat->id}/lost-messages", [
            ...self::FACTS,
            'bytes' => 'many',
        ])->assertUnprocessable();

        $log->shouldNotHaveReceived('warning');
    }
}
