<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Models\AwaitedReader;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Core/Inboxes/database/migrations/2027_02_12_103000_keep_who_still_has_to_read_a_message.php')]
final class AwaitedReadersMigrationTest extends EngineTestCase
{
    use SeedsInbox;

    private const string MIGRATION = '2027_02_12_103000_keep_who_still_has_to_read_a_message.php';

    #[WritesRecords('Messages of an older version, which did not keep who still had to read them.')]
    public function test_what_waited_for_a_member_before_the_update_still_waits_after_it(): void
    {
        $user = $this->actor();
        $agent = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->openInbox('Bike shop', [$user, $agent])->id;

        $read = $this->asActor($user, static fn (): MessageHeader => $inboxes->send($inboxId, 'Read before'));
        $unread = $this->asActor($user, static fn (): MessageHeader => $inboxes->send($inboxId, 'Not read yet'));

        $this->asActor($agent, static fn () => $inboxes->read($inboxId, [$read->id => $read->version]));

        DB::statement('drop table awaited_readers');

        $migration = require base_path('domain/Core/Inboxes/database/migrations/'.self::MIGRATION);

        $migration->up();

        $waiting = $inboxes->findMessages(MessageFilters::inInbox($inboxId)->waitingFor($agent));

        $this->assertSame([$unread->id], $waiting->pluck('id')->values()->all());
        $this->assertSame(1, new AwaitedReader()->newQuery()->count());
    }
}
