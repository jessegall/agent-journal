<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Migrations;

use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Tests\Support\SeedsChatPins;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Chat/database/migrations/2027_01_08_200100_delete_the_marks_cards_and_pins_of_a_chat_with_it.php')]
final class DeleteChatRecordsMigrationTest extends EngineTestCase
{
    use SeedsChatPins;
    use SeedsDockItems;

    /**
     * The tables whose records belong to one chat.
     */
    private const array TABLES = ['chat_marks', 'chat_dock_items', 'chat_pins'];

    public function test_the_marks_cards_and_pins_of_a_chat_go_with_it_and_those_of_another_stay(): void
    {
        $deletedId = $this->filledChat();
        $keptId = $this->filledChat();

        $this->dispatch(new DeleteInboxCommand($deletedId));

        foreach (self::TABLES as $table) {
            $this->assertSame([$keptId], DB::table($table)->distinct()->pluck('inbox_id')->all(), $table);
        }
    }

    #[WritesRecords('a chat that went without its marks, cards and pins, as they did before the upgrade')]
    public function test_an_upgrade_deletes_what_a_chat_that_is_gone_left_behind(): void
    {
        $goneId = $this->filledChat();
        $keptId = $this->filledChat();

        $path = 'domain/Chat/database/migrations/2027_01_08_200100_delete_the_marks_cards_and_pins_of_a_chat_with_it.php';
        $migration = require base_path($path);

        $migration->down();
        DB::table('inboxes')->where('id', $goneId)->delete();
        $migration->up();

        foreach (self::TABLES as $table) {
            $this->assertSame([$keptId], DB::table($table)->distinct()->pluck('inbox_id')->all(), $table);
        }
    }

    /**
     * A chat with a mark, a docked card and a pin, by its id.
     */
    private function filledChat(): string
    {
        $chatId = $this->dockChat();
        $mark = CreateChatMarkData::new(ChatMarkType::Working, 'Reading');

        $this->dispatch(new CreateChatMarkCommand($chatId, $mark));
        $this->dockBookmark($chatId);
        $this->pin($chatId, 'https://example.com/booking');

        return $chatId;
    }
}
