<?php

declare(strict_types=1);

namespace Tests\Engine;

use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('database/migrations/2027_02_12_112303_index_waiting_work_and_ordered_lists.php')]
final class WaitingWorkIndexesTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_fresh_install_indexes_waiting_work_and_ordered_lists(): void
    {
        $this->assertIndexesExist();
    }

    public function test_an_upgrade_keeps_existing_records_and_adds_the_indexes(): void
    {
        $path = base_path('database/migrations/2027_02_12_112303_index_waiting_work_and_ordered_lists.php');
        $migration = require $path;
        $migration->down();

        $inbox = $this->openInbox('Kept during the upgrade');
        $migration->up();

        $this->assertDatabaseHas('inboxes', ['id' => $inbox->id]);
        $this->assertIndexesExist();
    }

    /**
     * Checks each index on the table that uses it.
     */
    private function assertIndexesExist(): void
    {
        $this->assertTrue(Schema::hasIndex('agents', ['account_id']));
        $this->assertTrue(Schema::hasIndex('agent_assignments', ['parent_actor_id', 'request_digest']));
        $this->assertTrue(Schema::hasIndex('inboxes', ['created_at', 'id']));
        $this->assertTrue(Schema::hasIndex('terminal_chats', 'terminal_chats_connected_until_index'));
        $this->assertTrue(Schema::hasIndex('machine_agents', 'machine_agents_pending_move_index'));
        $this->assertTrue(Schema::hasIndex('machine_agents', 'machine_agents_unreported_wait_index'));
    }
}
