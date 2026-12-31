<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Bus\DeferredDisplays;
use App\Engine\Bus\MessagesSent;
use App\Engine\Records\RecordReference;
use App\Http\Live\RaisedGroupCollector;
use App\Http\Live\RecordChangeBroadcaster;
use App\Http\Live\RecordsChanged;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Container\Container;
use Illuminate\Contracts\Broadcasting\Broadcaster;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Engine\Fixtures\Box;
use Tests\Engine\Fixtures\BoxOpened;
use Tests\Engine\Fixtures\BoxStocked;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(RecordChangeBroadcaster::class)]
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
            static fn (RecordsChanged $change): bool => $change->userIds === [$user->actorId()] && $change->group === 'BoxEvent',
        );
    }

    public function test_on_a_server_that_keeps_running_the_request_learns_what_it_changed_itself(): void
    {
        $server = Container::getInstance();
        $request = clone $this->app;

        // A request works in a copy of the app, while the dispatcher was made by the app the server started with.
        $request->forgetScopedInstances();
        Container::setInstance($request);

        try {
            event(new BoxStocked('shelf-1'));

            $this->assertSame(['BoxEvent'], $request->make(RaisedGroupCollector::class)->all());
        } finally {
            Container::setInstance($server);
        }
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

    public function test_the_commands_of_one_batch_of_hooks_send_one_change_at_its_end(): void
    {
        $this->actor();

        Event::fake([RecordsChanged::class]);

        $displays = $this->app->make(DeferredDisplays::class);

        $displays->gatherFromNow();

        foreach (['shelf-1', 'shelf-2', 'shelf-3'] as $shelfId) {
            event(new BoxStocked($shelfId));
            event(new MessagesSent());
        }

        $displays->runHeld();

        event(new BoxStocked('shelf-4'));
        event(new MessagesSent());

        Event::assertNotDispatched(RecordsChanged::class);

        $displays->runLast();

        Event::assertDispatchedTimes(RecordsChanged::class, 1);

        event(new BoxStocked('shelf-5'));
        event(new MessagesSent());

        Event::assertDispatchedTimes(RecordsChanged::class, 2);
    }

    public function test_an_event_of_a_placed_group_is_broadcast_by_its_group_and_at_the_record_it_happened_in(): void
    {
        $this->actor();

        Event::fake([RecordsChanged::class]);
        Relation::morphMap(['test_box' => Box::class]);

        event(new BoxOpened('box-1'));
        event(new BoxOpened('box-2'));
        event(new MessagesSent());

        $groups = Event::dispatched(RecordsChanged::class)->map(static fn (array $sent): string => $sent[0]->group);
        $first = RecordReference::to(Box::class, 'box-1')->toText();
        $second = RecordReference::to(Box::class, 'box-2')->toText();
        $expected = ['BoxContentEvent', "BoxContentEvent@{$first}", "BoxContentEvent@{$second}"];

        $this->assertEqualsCanonicalizing($expected, $groups->all());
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
