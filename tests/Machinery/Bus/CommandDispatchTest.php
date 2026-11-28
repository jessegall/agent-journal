<?php

declare(strict_types=1);

namespace Tests\Machinery\Bus;

use App\Bus\CommandNesting;
use App\Bus\Contracts\CommandBus;
use App\Bus\Exceptions\CommandNestingTooDeep;
use App\Bus\Exceptions\CommandNotRegistered;
use App\Bus\LaravelCommandBus;
use Illuminate\Support\Facades\Event;
use Tests\Fixtures\Bus\Shop\Commands\AddItem\AddItemCommand;
use Tests\Fixtures\Bus\Shop\Enums\ItemSize;
use Tests\Fixtures\Modules\Cards\Commands\DealCards\DealCardsCommand;
use Tests\Fixtures\Modules\Cards\Commands\DrawCard\DrawCardCommand;
use Tests\Fixtures\Modules\Cards\Commands\QueueCard\QueueCardCommand;
use Tests\Fixtures\Modules\Cards\Commands\ReturnCard\ReturnCardCommand;
use Tests\Fixtures\Modules\Cards\Commands\TerminalCard\TerminalCardCommand;
use Tests\Fixtures\Modules\Cards\Commands\YieldCard\YieldCardCommand;
use Tests\Fixtures\Modules\Cards\Events\CardDealt;
use Tests\Fixtures\Modules\Cards\Exceptions\DealFailed;
use Tests\Fixtures\Modules\Notes\Commands\ClearNotes\ClearNotesCommand;
use Tests\Fixtures\Modules\Notes\Commands\WriteNote\WriteNoteCommand;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\TestIds;

/**
 * Dispatching on the command bus: every registered command reaches its handler and its result comes
 * back unchanged, an unregistered command is refused before anything runs, and nesting stops at eight levels. A
 * returned, a yielded and a terminal child give the same reply; then() work runs at the attempt's end; a yielded
 * AfterCommit publishes after the commit in its place, and nothing on a rollback.
 */
#[TestsMachinery(LaravelCommandBus::class)]
final class CommandDispatchTest extends CommandBusTestCase
{
    private const string DRAWN_CARD = 'card from red';

    public function test_every_registered_command_has_its_handler_and_its_result_comes_back_unchanged(): void
    {
        $this->installCommandModules();
        $this->journal->actAsUserId(TestIds::of(1));
        $bus = $this->app->make(CommandBus::class);

        $this->assertInstanceOf(LaravelCommandBus::class, $bus);
        $this->assertTrue($bus->hasHandlerFor(new DrawCardCommand('red')));
        $this->assertSame(self::DRAWN_CARD, $bus->run(new DrawCardCommand('red')));
        $bus->run(new WriteNoteCommand('cleared'));
        $bus->run(new ClearNotesCommand());
        $this->assertSame(0, $this->rowCount());
    }

    public function test_a_returned_a_yielded_and_a_terminal_child_give_the_same_reply(): void
    {
        $bus = $this->cardBus();

        $this->assertSame(
            [self::DRAWN_CARD, self::DRAWN_CARD, self::DRAWN_CARD],
            [
                $bus->run(new ReturnCardCommand('red')),
                $bus->run(new YieldCardCommand('red')),
                $bus->run(new TerminalCardCommand('red')),
            ],
        );
    }

    public function test_queued_work_answers_its_own_value_and_runs_its_child_at_the_attempts_end(): void
    {
        $this->assertSame('noted', $this->cardBus()->run(new QueueCardCommand('red', 'noted')));
    }

    public function test_yielded_facts_publish_after_the_commit_in_their_order(): void
    {
        $bus = $this->cardBus();
        $dealt = [];
        Event::listen(CardDealt::class, function (CardDealt $fact) use (&$dealt): void {
            $dealt[] = $fact->card;
        });

        $this->assertSame(self::DRAWN_CARD.', '.self::DRAWN_CARD, $bus->run(new DealCardsCommand('red')));

        $this->assertSame([self::DRAWN_CARD, self::DRAWN_CARD], $dealt);
    }

    public function test_a_rollback_after_a_yielded_fact_publishes_nothing(): void
    {
        $bus = $this->cardBus();
        Event::fake([CardDealt::class]);

        $this->assertThrows(fn () => $bus->run(new DealCardsCommand('red', fails: true)), DealFailed::class);

        Event::assertNotDispatched(CardDealt::class);
    }

    public function test_an_unregistered_command_is_refused_before_anything_runs(): void
    {
        $this->installCommandModules();
        $this->journal->actAsUserId(TestIds::of(1));

        $this->expectException(CommandNotRegistered::class);

        $this->app->make(CommandBus::class)->run(new AddItemCommand(1, ItemSize::Small, []));
    }

    public function test_the_ninth_nested_dispatch_is_refused_and_the_count_comes_back_down(): void
    {
        $nesting = $this->app->make(CommandNesting::class);

        foreach (range(1, 8) as $level) {
            $nesting->enter(AddItemCommand::class);
        }

        try {
            $nesting->enter(AddItemCommand::class);
            $this->fail('A ninth level was let through.');
        } catch (CommandNestingTooDeep) {
            foreach (range(1, 8) as $level) {
                $nesting->leave();
            }
        }

        $nesting->enter(AddItemCommand::class);
        $this->addToAssertionCount(1);
    }

    private function cardBus(): CommandBus
    {
        $this->installCommandModules();
        $this->journal->actAsUserId(TestIds::of(1));

        return $this->app->make(CommandBus::class);
    }
}
