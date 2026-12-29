<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Migrations;

use Domain\Chat\Tests\Support\SendsBulkMessages;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Chat/database/migrations/2027_02_15_102373_let_a_bulk_message_stand_in_a_chat_as_one_card.php')]
final class BulkMessageCardMigrationTest extends EngineTestCase
{
    use SendsBulkMessages;

    #[WritesRecords('a chat_marks table that knows no card of a message to several agents, as it was before the upgrade')]
    public function test_an_upgrade_leaves_the_boxes_from_before_as_they_are_and_puts_the_next_message_on_a_card(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $this->openSenderChat();

        $agents = [$this->otherAgent(), $this->otherAgent()];

        foreach ($agents as $agent) {
            $this->sendToAll([$agent]);
        }

        $before = $this->entriesInChat();

        DB::statement('alter table chat_marks drop constraint chat_marks_bulk_message_is_named');
        DB::statement('alter table chat_marks drop constraint chat_marks_others_have_a_subject');
        DB::statement(<<<'SQL'
            alter table chat_marks add constraint chat_marks_others_have_a_subject
            check ((type in ('agent-messages', 'work-message')) = (subject is null))
            SQL);

        Schema::table('chat_marks', static function (Blueprint $table): void {
            $table->dropColumn('bulk_id');
        });

        $this->migrate('2027_02_15_102373_let_a_bulk_message_stand_in_a_chat_as_one_card');
        $this->migrate('2027_03_05_100000_read_the_lines_of_a_bulk_message_in_order');

        $this->assertSame($before, $this->entriesInChat());

        $this->sendToAll($agents, 'For both.');

        $this->assertSame(
            ['talk', 'talk', 'bulk-message'],
            array_column($this->entriesInChat(), 'type'),
        );
    }

    /**
     * Runs the migration of Chat with this name.
     */
    private function migrate(string $name): void
    {
        $migration = require base_path("domain/Chat/database/migrations/{$name}.php");

        $migration->up();
    }
}
