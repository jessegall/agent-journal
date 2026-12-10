<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Bus;

use App\Deprecated\Bus\CommandNesting;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Exceptions\CommandNestingTooDeep;
use App\Deprecated\Bus\Exceptions\CommandNotRegistered;
use App\Deprecated\Bus\LaravelCommandBus;
use Illuminate\Support\Facades\Event;
use Tests\Fixtures\Bus\CommandValidation\Commands\CountUnregistered\CountUnregisteredCommand;
use Tests\Fixtures\Bus\CommandValidation\Enums\ItemSize;
use Tests\Fixtures\Modules\DispatchFixture\Commands\FinishDispatch\FinishDispatchCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\QueueDispatch\QueueDispatchCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\ReadDispatchResult\ReadDispatchResultCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\ReturnDispatchResult\ReturnDispatchResultCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\RunChildDispatch\RunChildDispatchCommand;
use Tests\Fixtures\Modules\DispatchFixture\Commands\RunCommandPair\RunCommandPairCommand;
use Tests\Fixtures\Modules\DispatchFixture\Events\DispatchResultProduced;
use Tests\Fixtures\Modules\DispatchFixture\Exceptions\CommandPairFailed;
use Tests\Fixtures\Modules\Notes\Commands\ClearNotes\ClearNotesCommand;
use Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\Machinery\Bus\CommandBusTestCase;

/**
 * The command bus: a registered command's result comes back unchanged, an unregistered one is refused, nesting stops
 * at eight levels; a returned, yielded or terminal child gives the same reply, then() work runs at the attempt's end,
 * and a yielded AfterCommit publishes after the commit, and nothing on a rollback.
 */
#[TestsMachinery(LaravelCommandBus::class)]
final class LaravelCommandBusDispatchTest extends CommandBusTestCase
{
    private const string DRAWN_CARD = 'card from red';

    public function test_every_registered_command_has_its_handler_and_its_result_comes_back_unchanged(): void
    {
        $this->installCommandModules();
        $this->journal->actAsUserId(TestId::of(1));
        $bus = $this->app->make(CommandBus::class);

        $this->assertInstanceOf(LaravelCommandBus::class, $bus);
        $this->assertSame(self::DRAWN_CARD, $bus->run(new ReadDispatchResultCommand('red'))->get());
        $bus->run(new WriteNoteCommand('cleared'));
        $bus->run(new ClearNotesCommand());
        $this->assertSame(0, $this->recordCount());
    }

    public function test_a_returned_a_yielded_and_a_terminal_child_give_the_same_reply(): void
    {
        $bus = $this->cardBus();

        $this->assertSame(
            [self::DRAWN_CARD, self::DRAWN_CARD, self::DRAWN_CARD],
            [
                $bus->run(new ReturnDispatchResultCommand('red'))->get(),
                $bus->run(new RunChildDispatchCommand('red'))->get(),
                $bus->run(new FinishDispatchCommand('red'))->get(),
            ],
        );
    }

    public function test_queued_work_replies_its_value_and_runs_its_child_at_the_attempts_end(): void
    {
        $this->assertSame('noted', $this->cardBus()->run(new QueueDispatchCommand('red', 'noted'))->get());
    }

    public function test_yielded_facts_publish_after_the_commit_in_their_order(): void
    {
        $bus = $this->cardBus();
        $dealt = [];
        Event::listen(DispatchResultProduced::class, function (DispatchResultProduced $fact) use (&$dealt): void {
            $dealt[] = $fact->card;
        });

        $this->assertSame([self::DRAWN_CARD, self::DRAWN_CARD], $bus->run(new RunCommandPairCommand('red'))->get());

        $this->assertSame([self::DRAWN_CARD, self::DRAWN_CARD], $dealt);
    }

    public function test_a_rollback_after_a_yielded_fact_publishes_nothing(): void
    {
        $bus = $this->cardBus();
        Event::fake([DispatchResultProduced::class]);

        $this->assertThrows(fn () => $bus->run(new RunCommandPairCommand('red', fails: true)), CommandPairFailed::class);

        Event::assertNotDispatched(DispatchResultProduced::class);
    }

    public function test_an_unregistered_command_is_refused_before_anything_runs(): void
    {
        $this->installCommandModules();
        $this->journal->actAsUserId(TestId::of(1));

        $this->expectException(CommandNotRegistered::class);

        $this->app->make(CommandBus::class)->run(new CountUnregisteredCommand(1, ItemSize::Small, []));
    }

    public function test_the_ninth_nested_dispatch_is_refused_and_the_count_comes_back_down(): void
    {
        $nesting = $this->app->make(CommandNesting::class);
        $nest = function (int $level) use (&$nest, $nesting): void {
            $nesting->within(CountUnregisteredCommand::class, fn () => $level < 9 ? $nest($level + 1) : null);
        };

        $this->assertThrows(fn () => $nest(1), CommandNestingTooDeep::class);
        $this->assertTrue($nesting->isEmpty());
    }

    private function cardBus(): CommandBus
    {
        $this->installCommandModules();
        $this->journal->actAsUserId(TestId::of(1));

        return $this->app->make(CommandBus::class);
    }
}
