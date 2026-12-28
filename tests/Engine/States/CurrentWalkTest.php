<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\States\CurrentWalk;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CurrentWalk::class)]
final class CurrentWalkTest extends EngineTestCase
{
    /**
     * How often the value was read so far.
     */
    private int $reads = 0;

    private CurrentWalk $walk;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->walk = $this->app->make(CurrentWalk::class);
    }

    public function test_the_states_of_one_walk_share_what_the_first_of_them_read(): void
    {
        $this->walk->during(function (): void {
            $this->assertSame([1, 1], [$this->remember('agent'), $this->remember('agent')]);
            $this->assertSame(2, $this->remember('run'));
        });
    }

    public function test_the_next_walk_and_a_read_between_walks_read_anew(): void
    {
        $this->walk->during(fn (): int => $this->remember('agent'));

        $this->assertSame([2, 3], [$this->remember('agent'), $this->remember('agent')]);

        $this->walk->during(fn () => $this->assertSame(4, $this->remember('agent')));
    }

    public function test_a_walk_inside_another_shares_nothing_with_it(): void
    {
        $this->walk->during(function (): void {
            $this->remember('agent');

            $this->walk->during(fn () => $this->assertSame(2, $this->remember('agent')));

            $this->assertSame(3, $this->remember('agent'));
        });
    }

    public function test_work_that_goes_on_shares_what_the_walk_read_until_it_is_closed(): void
    {
        $this->walk->during(fn (): int => $this->remember('agent'));

        $this->assertSame(1, $this->walk->goOn(fn (): int => $this->remember('agent')));

        $this->walk->close();

        $this->assertSame(2, $this->walk->goOn(fn (): int => $this->remember('agent')));
    }

    /**
     * What the walk remembers under the key: how often a value was read by then.
     */
    private function remember(string $key): int
    {
        return $this->walk->remember($key, fn (): int => ++$this->reads);
    }
}
