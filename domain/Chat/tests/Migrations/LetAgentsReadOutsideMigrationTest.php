<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Migrations;

use Domain\Chat\Commands\LetAgentsReadOutside\LetAgentsReadOutsideCommand;
use Domain\Chat\Models\ChatSettings;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Chat/database/migrations/2027_03_09_100000_let_agents_read_outside_their_folder.php')]
final class LetAgentsReadOutsideMigrationTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_an_upgrade_lets_the_agents_of_every_chat_read_outside_their_folder(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;

        $this->dispatch(new LetAgentsReadOutsideCommand($chatId, false));

        $path = 'domain/Chat/database/migrations/2027_03_09_100000_let_agents_read_outside_their_folder.php';
        $migration = require base_path($path);

        $migration->up();

        $this->assertTrue(ChatSettings::ofChat($chatId)->lets_read_outside);
        $this->assertSame(0, DB::table('chat_settings')->where('lets_read_outside', false)->count());
    }
}
