<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Migrations;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Core/Inboxes/database/migrations/2027_02_14_101668_keep_the_moment_of_messages_within_a_second.php')]
final class KeepMessageMomentMigrationTest extends EngineTestCase
{
    use SeedsInbox;

    #[WritesRecords('a messages table that keeps whole seconds, as it did before the upgrade')]
    public function test_an_upgrade_keeps_the_time_of_every_message_and_the_order_within_the_next_second(): void
    {
        Schema::table('messages', function (Blueprint $table): void {
            $table->timestampTz('created_at', 0)->nullable()->change();
            $table->timestampTz('updated_at', 0)->nullable()->change();
        });

        $this->freezeSecond();

        $inbox = $this->inboxWith($this->actor());
        $before = $this->domain(InboxesApi::class)->send($inbox->id, 'Before the upgrade');
        $writtenAt = DB::table('messages')->where('id', $before->id)->value('created_at');

        $path = 'domain/Core/Inboxes/database/migrations/2027_02_14_101668_keep_the_moment_of_messages_within_a_second.php';
        $migration = require base_path($path);

        $migration->up();

        $this->assertSame($writtenAt, DB::table('messages')->where('id', $before->id)->value('created_at'));

        $this->travel(1250)->milliseconds();
        $after = $this->domain(InboxesApi::class)->send($inbox->id, 'After the upgrade');

        $this->assertTrue(now()->equalTo(DB::table('messages')->where('id', $after->id)->value('created_at')));
    }
}
