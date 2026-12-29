<?php

declare(strict_types=1);

namespace Tests\Engine\Hooks;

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
use Tests\Hooks\CountWorkProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountedRedis;

#[TestSubject(CountWorkProvider::class)]
final class CountWorkProviderTest extends TestDomainTestCase
{
    private CountedRedis $redis;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();

        $this->redis = new CountedRedis();

        $this->app->instance(Factory::class, $this->redis);

        $this->app->register(CountWorkProvider::class);
    }

    public function test_a_command_that_met_another_twice_is_named_with_the_statement_it_was_refused_on(): void
    {
        $this->outsideTestTransaction(function (): void {
            $box = $this->dispatch(new StockBoxCommand('Fiction'));

            $this->changeBoxMeanwhile(times: 2);

            $this->dispatch(new LabelBoxCommand($box->id, LabelBoxData::from(['label' => 'History'])));
        });

        $this->assertSame([
            'done again: LabelBoxCommand' => 2,
            'done again: LabelBoxCommand, at update engine_boxes' => 2,
        ], $this->commandsDoneAgain());
    }

    public function test_a_command_that_is_done_once_is_not_among_them_whatever_follows_it(): void
    {
        Event::listen(BoxStocked::class, static fn (): mixed => DB::transaction(static fn (): int => Box::query()->count()));

        $this->outsideTestTransaction(function (): void {
            $this->dispatch(new StockBoxCommand('Fiction'));
            $this->dispatch(new StockBoxCommand('Travel'));
        });

        $this->assertSame([], $this->commandsDoneAgain());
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
     * How often each command was done again, as it is written down when a program ends.
     *
     * @return array<string, int>
     */
    private function commandsDoneAgain(): array
    {
        event(new CommandFinished('play', new ArrayInput([]), new NullOutput(), 0));

        return array_filter(
            $this->redis->counts,
            static fn (string $name): bool => str_starts_with($name, CountWorkProvider::DONE_AGAIN),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
