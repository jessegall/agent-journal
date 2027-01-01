<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Actors\JournalActor;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use App\Engine\States\Models\ActorFrame;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Sleep;
use RuntimeException;
use Tests\Engine\Fixtures\Box;
use Tests\Engine\Fixtures\BoxCounted;
use Tests\Engine\Fixtures\BoxesHandedOver;
use Tests\Engine\Fixtures\BoxSigned;
use Tests\Engine\Fixtures\BoxStocked;
use Tests\Engine\Fixtures\StockBoxCommand;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;

#[TestSubject(ListenEventCommand::class)]
final class ListenEventTest extends TestDomainTestCase
{
    public function test_an_event_reaches_the_states_that_handle_it_and_what_they_yield_is_pushed(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new PushRootStatesCommand($actorId));
        $this->dispatch(new ListenEventCommand($actorId, new BoxStocked('box-1')));

        $this->assertSame(['boxes.root'], $this->stackTypesOf($actorId));

        $this->dispatch(new ListenEventCommand($actorId, new BoxStocked('box-2')));

        $this->assertSame(['boxes.check', 'boxes.root'], $this->stackTypesOf($actorId));
    }

    public function test_an_event_a_state_raises_about_its_own_actor_is_walked_with_the_walk_that_raised_it(): void
    {
        $actorId = $this->rootedActorId();
        $counted = new BoxCounted($actorId, [new BoxSigned('first')]);
        $sent = $this->sentAfterHandover($actorId, [$counted, new BoxSigned('second')]);

        $this->assertSame(1, $this->countedBy($actorId));
        $this->assertSame(['walked here', 'first', 'second'], $sent);
    }

    public function test_an_event_behind_something_that_was_sent_waits_for_it_and_gets_a_walk_of_its_own(): void
    {
        $actorId = $this->rootedActorId();
        $counted = new BoxCounted($actorId, [new BoxSigned('second')]);
        $sent = $this->sentAfterHandover($actorId, [new BoxSigned('first'), $counted]);

        $this->assertSame(1, $this->countedBy($actorId));
        $this->assertEqualsCanonicalizing(['first', 'second', 'walked by itself'], $sent);
        $this->assertSame('first', $sent[0]);
    }

    public function test_an_event_about_another_actor_goes_to_that_one(): void
    {
        $actorId = $this->rootedActorId();
        $otherId = $this->rootedActorId();

        $this->sentAfterHandover($actorId, [new BoxCounted($otherId)]);

        $this->assertSame([0, 1], [$this->countedBy($actorId), $this->countedBy($otherId)]);
    }

    public function test_an_event_raised_again_while_it_is_walked_is_walked_once_more_and_never_again(): void
    {
        $actorId = $this->rootedActorId();

        $this->dispatch(new ListenEventCommand($actorId, new BoxCounted($actorId, isRepeated: true)));

        $this->assertSame(2, $this->countedBy($actorId));

        $this->sentAfterHandover($actorId, [new BoxCounted($actorId, isRepeated: true)]);

        $this->assertSame(4, $this->countedBy($actorId));
    }

    public function test_an_event_whose_walk_runs_commands_at_once_gets_a_walk_of_its_own(): void
    {
        $actorId = $this->rootedActorId();

        $this->sentAfterHandover($actorId, [
            new BoxCounted($actorId, [new StockBoxCommand('Fiction')], runsBatch: true),
        ]);

        $this->assertSame(1, $this->countedBy($actorId));
        $this->assertSame(['Fiction'], Box::query()->pluck('label')->all());
    }

    public function test_a_fault_in_the_walk_of_an_event_costs_nothing_else_and_the_event_gets_a_walk_of_its_own(): void
    {
        Exceptions::fake();

        $actorId = $this->rootedActorId();
        $faults = 0;

        ActorFrame::updated(static function () use (&$faults): void {
            if (++$faults === 1) {
                throw new RuntimeException('The first count fails.');
            }
        });

        $sent = $this->sentAfterHandover($actorId, [new BoxCounted($actorId), new BoxSigned('second')]);

        Exceptions::assertReported(RuntimeException::class);

        $this->assertSame(['walked by itself', 'second'], $sent);
        $this->assertSame(1, $this->countedBy($actorId));
    }

    #[WritesRecords('takes away the actor that was made outside the transaction of the test')]
    public function test_a_conflict_in_the_walk_of_an_event_has_all_of_it_done_again_and_nothing_happens_twice(): void
    {
        Sleep::fake();
        Exceptions::fake();

        $tries = 0;
        $sent = [];
        $counted = 0;

        $this->outsideTestTransaction(function () use (&$tries, &$sent, &$counted): void {
            $actorId = $this->rootedActorId();

            try {
                ActorFrame::updated(static function () use (&$tries): void {
                    if (++$tries === 1) {
                        DB::statement('do $$ begin raise exception using errcode = \'40P01\'; end $$');
                    }
                });

                $sent = $this->sentAfterHandover($actorId, [new BoxCounted($actorId), new BoxSigned('second')]);
                $counted = $this->countedBy($actorId);
            } finally {
                DB::table('actor_frames')->where('actor_id', $actorId)->delete();
                DB::table('users')->where('id', $actorId)->delete();
                DB::table('actors')->where('id', $actorId)->delete();
            }
        });

        Exceptions::assertNothingReported();

        $this->assertSame(2, $tries);
        $this->assertSame(['walked here', 'second'], $sent);
        $this->assertSame(1, $counted);
        $this->assertDatabaseHas('actors', ['id' => JournalActor::ID]);
    }

    /**
     * Has the root state of the actor yield the messages, and gives what listeners outside the states then get: the
     * label of each signed box, and for a counted one whether the walk that raised it had it walked too.
     *
     * @param  string  $actorId
     * @param  list<BusMessage>  $messages
     * @return list<string>
     */
    private function sentAfterHandover(string $actorId, array $messages): array
    {
        $sent = [];

        Event::listen(BoxSigned::class, static function (BoxSigned $event) use (&$sent): void {
            $sent[] = $event->signerId;
        });

        Event::listen(BoxCounted::class, static function (BoxCounted $event) use (&$sent): void {
            $sent[] = $event->isWalked ? 'walked here' : 'walked by itself';
        });

        $this->dispatch(new ListenEventCommand($actorId, new BoxesHandedOver($actorId, $messages)));

        return $sent;
    }

    /**
     * How many boxes the root state of the actor counted.
     */
    private function countedBy(string $actorId): int
    {
        return ActorFrame::query()->forActor($actorId)->forTypes(['boxes.root'])->sole()->data['boxesCounted'];
    }

    /**
     * The id of a new actor whose stack holds the root state.
     */
    private function rootedActorId(): string
    {
        $actorId = $this->newActor()->actorId();

        $this->dispatch(new PushRootStatesCommand($actorId));

        return $actorId;
    }

    /**
     * The types of the actor's frames, top first.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function stackTypesOf(string $actorId): array
    {
        return ActorFrame::query()->forActor($actorId)->topFirst()->get()->pluck('type')->all();
    }
}
