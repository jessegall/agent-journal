<?php

declare(strict_types=1);

namespace Tests\Engine\Replay;

use Illuminate\Console\Events\CommandFinished;
use Illuminate\Contracts\Redis\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Sleep;
use Override;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Tests\Engine\Fixtures\Box;
use Tests\Engine\Fixtures\BoxStocked;
use Tests\Engine\Fixtures\LabelBoxCommand;
use Tests\Engine\Fixtures\LabelBoxData;
use Tests\Engine\Fixtures\StockBoxCommand;
use Tests\Engine\TestDomainTestCase;
use Tests\Hooks\Counting\CountWorkProvider;
use Tests\Hooks\Counting\DoneAgainCounter;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(DoneAgainCounter::class)]
final class DoneAgainCounterTest extends TestDomainTestCase
{
    private KeptCounts $kept;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();

        $this->kept = new KeptCounts();

        $this->app->instance(Factory::class, $this->kept);
        $this->app->register(CountWorkProvider::class);
    }

    public function test_a_command_that_met_another_twice_is_named_with_the_statement_it_was_refused_on(): void
    {
        $this->outsideTestTransaction(function (): void {
            $box = $this->dispatch(new StockBoxCommand('Fiction'));

            $this->changeBoxMeanwhile(times: 2);

            $this->dispatch(new LabelBoxCommand($box->id, LabelBoxData::from(['label' => 'History'])));
        });

        $this->writeCounts();

        $this->assertSame(2, $this->kept->totalOf(DoneAgainCounter::COMMANDS));
        $this->assertSame(2, $this->kept->of(DoneAgainCounter::COMMANDS, 'LabelBoxCommand'));
        $this->assertSame(2, $this->kept->of(DoneAgainCounter::STATEMENTS, 'LabelBoxCommand, at update engine_boxes'));
    }

    public function test_a_command_that_is_done_once_is_not_among_them_whatever_follows_it(): void
    {
        Event::listen(BoxStocked::class, static fn (): mixed => DB::transaction(static fn (): int => Box::query()->count()));

        $this->outsideTestTransaction(function (): void {
            $this->dispatch(new StockBoxCommand('Fiction'));
            $this->dispatch(new StockBoxCommand('Travel'));
        });

        $this->writeCounts();

        $this->assertSame(0, $this->kept->totalOf(DoneAgainCounter::COMMANDS));
    }

    /**
     * Has another request change the box right before a command does, this many times.
     */
    private function changeBoxMeanwhile(int $times): void
    {
        $other = DB::connectUsing('other_request', DB::connection()->getConfig());

        Box::updating(static function (Box $box) use (&$times, $other): void {
            if ($times-- > 0) {
                $other->table('engine_boxes')->where('id', $box->id)->update(['label' => "Changed, {$times} to go"]);
            }
        });
    }

    /**
     * Writes the counts down as a program does when it ends.
     */
    private function writeCounts(): void
    {
        event(new CommandFinished('play', new ArrayInput([]), new NullOutput(), 0));
    }
}
