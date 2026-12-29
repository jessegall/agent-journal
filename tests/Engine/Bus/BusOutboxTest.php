<?php

declare(strict_types=1);

namespace Tests\Engine\Bus;

use App\Engine\Bus\BusOutbox;
use App\Engine\Bus\LeftMessageSender;
use App\Engine\Shell\Exceptions\ProcessRefused;
use Error;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Mockery;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Tests\Engine\Fixtures\Box;
use Tests\Engine\Fixtures\BoxStocked;
use Tests\Engine\Fixtures\StockTwoBoxesCommand;
use Tests\Engine\TestDomainTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;

#[TestSubject(BusOutbox::class)]
final class BusOutboxTest extends TestDomainTestCase
{
    use CountsDatabaseQueries;

    public function test_the_messages_of_a_command_that_were_sent_leave_nothing_in_the_outbox(): void
    {
        $this->actor();

        $queries = $this->queriesOn('bus_outbox', fn () => $this->dispatch(new StockTwoBoxesCommand()));
        $deletes = array_filter($queries, str_starts_with(?, 'delete from "bus_outbox"'));

        $this->assertSame(['First', 'Second'], Box::query()->orderBy('label')->pluck('label')->all());
        $this->assertSame(0, DB::table('bus_outbox')->count());
        $this->assertCount(1, $deletes);
    }

    public function test_a_message_a_crash_left_unsent_is_sent_once_a_minute_has_passed(): void
    {
        $this->actor();
        $received = [];
        Event::listen(BoxStocked::class, static function (BoxStocked $event) use (&$received): void {
            $received[] = $event->boxId;
        });

        $this->app->make(BusOutbox::class)->keep([new BoxStocked('box-1')]);

        $this->app->call($this->app->make(LeftMessageSender::class)(...));
        $this->assertSame([], $received);

        $this->travel(2)->minutes();
        $this->app->call($this->app->make(LeftMessageSender::class)(...));
        $this->app->call($this->app->make(LeftMessageSender::class)(...));

        $this->assertSame(['box-1'], $received);
        $this->assertSame(0, DB::table('bus_outbox')->count());
    }

    public function test_a_kept_message_is_encrypted(): void
    {
        $this->app->make(BusOutbox::class)->keep([new BoxStocked('new-box')]);

        $stored = (string) DB::table('bus_outbox')->value('message');

        $this->assertStringNotContainsString('new-box', $stored.base64_decode($stored));
    }

    public function test_a_message_sent_later_is_sent_as_the_actor_whose_command_left_it(): void
    {
        $actorId = $this->actor()->actorId();
        $acting = [];
        Event::listen(BoxStocked::class, function () use (&$acting): void {
            $acting[] = $this->current()->actor()->actorId();
        });

        $this->app->make(BusOutbox::class)->keep([new BoxStocked('box-1')]);
        $this->travel(2)->minutes();

        $nobody = $this->current()->withoutActor(function (): bool {
            $this->app->call($this->app->make(LeftMessageSender::class)(...));

            return $this->current()->acting()->isEmpty();
        });

        $this->assertSame([$actorId], $acting);
        $this->assertTrue($nobody);
        $this->assertSame(0, DB::table('bus_outbox')->count());
    }

    public function test_the_messages_of_a_command_that_sends_them_for_longer_than_a_minute_are_sent_once(): void
    {
        $this->actor();
        $received = [];
        Event::listen(BoxStocked::class, function (BoxStocked $event) use (&$received): void {
            $received[] = $event->label;

            // Sent over and over again, the messages would come without an end.
            if (count($received) < 5) {
                $this->travel(50)->seconds();
                $this->app->call($this->app->make(LeftMessageSender::class)(...));
            }
        });

        $this->dispatch(new StockTwoBoxesCommand());

        $this->assertSame(['First', 'Second'], $received);
    }

    public function test_a_message_its_command_sent_in_the_meantime_is_not_sent_again(): void
    {
        $this->actor();
        $received = [];
        $outbox = $this->app->make(BusOutbox::class);
        [, $second] = $outbox->keep([new BoxStocked('first'), new BoxStocked('second')]);

        Event::listen(BoxStocked::class, static function (BoxStocked $event) use (&$received, $outbox, $second): void {
            $received[] = $event->boxId;

            $outbox->forget([$second]);
        });

        $this->travel(2)->minutes();
        $this->app->call($this->app->make(LeftMessageSender::class)(...));

        $this->assertSame(['first'], $received);
    }

    public function test_a_message_that_fails_for_good_is_let_go_of_and_any_other_failure_is_tried_again_for_a_day(): void
    {
        $this->actor();
        $received = [];
        Event::listen(BoxStocked::class, static function (BoxStocked $event) use (&$received): void {
            $received[] = $event->boxId;

            throw match ($event->boxId) {
                'older' => new Error('Not initialized'),
                'handled' => new UniqueConstraintViolationException('pgsql', '', [], new RuntimeException('Duplicate key')),
                default => new RuntimeException('No connection'),
            };
        });

        $this->app->make(BusOutbox::class)->keep([
            new BoxStocked('older'),
            new BoxStocked('handled'),
            new BoxStocked('unlucky'),
        ]);

        $this->travel(2)->minutes();
        $this->app->call($this->app->make(LeftMessageSender::class)(...));
        $this->app->call($this->app->make(LeftMessageSender::class)(...));

        $this->assertSame(['older', 'handled', 'unlucky', 'unlucky'], $received);
        $this->assertSame(1, DB::table('bus_outbox')->count());

        $this->travel(1)->days();
        $this->app->call($this->app->make(LeftMessageSender::class)(...));

        $this->assertSame(0, DB::table('bus_outbox')->count());
    }

    public function test_messages_that_keep_failing_hold_up_no_newer_one(): void
    {
        $this->actor();
        $received = [];

        Event::listen(BoxStocked::class, static function (BoxStocked $event) use (&$received): void {
            if ($event->boxId === 'unlucky') {
                throw new RuntimeException('No connection');
            }

            $received[] = $event->boxId;
        });

        $failing = array_fill(0, 200, new BoxStocked('unlucky'));

        $this->app->make(BusOutbox::class)->keep([...$failing, new BoxStocked('newer')]);

        $this->travel(2)->minutes();
        $this->app->call($this->app->make(LeftMessageSender::class)(...));

        $first = $received;

        $this->travel(1)->minutes();
        $this->app->call($this->app->make(LeftMessageSender::class)(...));

        $this->assertSame([], $first);
        $this->assertSame(['newer'], $received);
    }

    public function test_a_message_that_is_refused_is_logged_and_not_sent_again(): void
    {
        $this->actor();

        $log = Mockery::spy(LoggerInterface::class);

        $this->app->instance(LoggerInterface::class, $log);

        Event::listen(BoxStocked::class, static fn () => throw ProcessRefused::finished('process-1'));

        $this->app->make(BusOutbox::class)->keep([new BoxStocked('box-1')]);

        $this->travel(2)->minutes();
        $this->app->call($this->app->make(LeftMessageSender::class)(...));

        $this->assertSame(0, DB::table('bus_outbox')->count());

        $namesMessage = static fn (string $text, array $context): bool => $context['message'] === BoxStocked::class;

        $log->shouldHaveReceived('warning')->once()->withArgs($namesMessage);
    }

    #[WritesRecords('a message of a class that no longer exists')]
    public function test_a_stored_form_that_can_never_be_a_message_again_is_let_go_of(): void
    {
        $this->actor();

        DB::table('bus_outbox')->insert([
            'id' => '01JBROKENAAAAAAAAAAAAAAAAA',
            'message' => base64_encode(serialize(new BoxStocked('old-box'))),
            'created_at' => now()->subMinutes(5),
        ]);

        $this->app->call($this->app->make(LeftMessageSender::class)(...));

        $this->assertSame(0, DB::table('bus_outbox')->count());
    }
}
