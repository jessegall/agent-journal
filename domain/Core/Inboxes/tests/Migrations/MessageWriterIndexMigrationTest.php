<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Migrations;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\HookDatabase;

#[TestSubject('domain/Core/Inboxes/database/migrations/2028_01_02_100000_index_message_writers_by_inbox.php')]
final class MessageWriterIndexMigrationTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_install_and_upgrade_keep_existing_messages_and_their_index(): void
    {
        $inbox = $this->openInbox('Talk', $this->actor());
        $message = $this->domain(InboxesApi::class)->send($inbox->id, 'Hello');
        $columns = ['inbox_id', 'actor_id', 'created_at'];
        $path = 'domain/Core/Inboxes/database/migrations/2028_01_02_100000_index_message_writers_by_inbox.php';
        $migration = require base_path($path);

        $this->assertTrue(Schema::hasIndex('messages', $columns));
        DB::commit();

        try {
            $migration->down();
            $migration->up();
        } finally {
            HookDatabase::invalidateMigrationDigest(DB::connection());
            RefreshDatabaseState::$migrated = false;
            DB::beginTransaction();
        }

        $this->assertTrue(Schema::hasIndex('messages', $columns));
        $this->assertTrue($this->domain(InboxesApi::class)->findMessageById($message->id)->isDefined());
    }
}
