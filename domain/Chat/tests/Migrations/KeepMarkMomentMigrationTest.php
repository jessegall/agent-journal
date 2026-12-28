<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Migrations;

use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Chat/database/migrations/2027_02_14_111668_keep_the_moment_of_chat_marks_within_a_second.php')]
final class KeepMarkMomentMigrationTest extends EngineTestCase
{
    use SeedsInbox;

    #[WritesRecords('a chat_marks table that keeps whole seconds, as it did before the upgrade')]
    public function test_an_upgrade_keeps_the_time_of_every_mark_and_the_order_within_the_next_second(): void
    {
        Schema::table('chat_marks', function (Blueprint $table): void {
            $table->timestampTz('created_at', 0)->nullable()->change();
            $table->timestampTz('updated_at', 0)->nullable()->change();
        });

        $this->freezeSecond();

        $inboxId = $this->inboxWith($this->actor())->id;

        $this->markChat($inboxId, 'Before the upgrade');

        $writtenAt = DB::table('chat_marks')->value('created_at');
        $path = 'domain/Chat/database/migrations/2027_02_14_111668_keep_the_moment_of_chat_marks_within_a_second.php';
        $migration = require base_path($path);

        $migration->up();

        $this->assertSame($writtenAt, DB::table('chat_marks')->value('created_at'));

        $this->travel(1250)->milliseconds();
        $this->markChat($inboxId, 'After the upgrade');

        $this->assertTrue(now()->equalTo(DB::table('chat_marks')->max('created_at')));
    }

    /**
     * Puts a mark with the words in the chat.
     */
    private function markChat(string $inboxId, string $words): void
    {
        $data = CreateChatMarkData::new(ChatMarkType::Working, $words);

        $this->dispatch(new CreateChatMarkCommand($inboxId, $data));
    }
}
