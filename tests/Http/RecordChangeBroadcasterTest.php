<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Bus\MessagesSent;
use App\Engine\Testing\Attributes\Tests;
use App\Http\Live\RecordChangeBroadcaster;
use App\Http\Live\RecordsChanged;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Contracts\Broadcasting\Broadcaster;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Engine\Fixtures\BoxStocked;
use Tests\Engine\TestDomainTestCase;

#[Tests(RecordChangeBroadcaster::class)]
final class RecordChangeBroadcasterTest extends TestDomainTestCase
{
    public function test_a_domain_event_is_broadcast_to_every_user_by_its_group_once_the_messages_are_sent(): void
    {
        $user = new User();

        $user->name = 'Ada';
        $user->email = 'ada@example.com';
        $user->password = 'secret-words';

        $user->save();

        Event::fake([RecordsChanged::class]);

        event(new BoxStocked('shelf-1'));

        Event::assertNotDispatched(RecordsChanged::class);

        event(new MessagesSent());

        Event::assertDispatched(
            RecordsChanged::class,
            static fn (RecordsChanged $change): bool => $change->userId === $user->actorId() && $change->group === 'BoxEvent',
        );
    }

    public function test_events_of_one_group_in_one_batch_send_one_change_and_read_the_users_once(): void
    {
        $user = new User();

        $user->name = 'Ada';
        $user->email = 'ada@example.com';
        $user->password = 'secret-words';

        $user->save();

        Event::fake([RecordsChanged::class]);

        DB::enableQueryLog();

        event(new BoxStocked('shelf-1'));
        event(new BoxStocked('shelf-2'));
        event(new BoxStocked('shelf-3'));
        event(new MessagesSent());

        Event::assertDispatchedTimes(RecordsChanged::class, 1);

        $userReads = array_filter(DB::getQueryLog(), static fn (array $query): bool => str_contains($query['query'], 'select "id" from "users"'));

        $this->assertCount(1, $userReads);
    }

    public function test_work_goes_on_when_the_server_for_live_updates_cannot_be_reached(): void
    {
        $this->actor();

        $broadcaster = $this->createMock(Broadcaster::class);

        $broadcaster->expects($this->once())->method('broadcast')->willThrowException(new BroadcastException());

        Broadcast::extend('unreachable', static fn (): Broadcaster => $broadcaster);

        config([
            'broadcasting.default' => 'unreachable',
            'broadcasting.connections.unreachable' => ['driver' => 'unreachable'],
        ]);

        event(new BoxStocked('shelf-1'));
        event(new MessagesSent());
    }
}
