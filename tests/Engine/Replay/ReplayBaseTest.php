<?php

declare(strict_types=1);

namespace Tests\Engine\Replay;

use InvalidArgumentException;
use Tests\Hooks\Counting\ReplayBase;
use Tests\Hooks\Counting\ReplayVerdict;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReplayBase::class)]
final class ReplayBaseTest extends EngineTestCase
{
    use MadeUpPlay;

    public function test_several_plays_of_one_version_keep_the_most_of_each_number_and_nothing_else_of_them(): void
    {
        $base = new ReplayBase([])->withPlays('made-up', [
            $this->madeUpPlay(queries: 100, all: 1_050),
            $this->madeUpPlay(queries: 120, all: 1_000, code: ['select actors: Hooks.php:4' => 1]),
        ]);

        $counts = $base->countsOf('made-up');

        $this->assertSame(1_050, $counts?->all['queries']);
        $this->assertSame(2, $counts->all['containers made']);
        $this->assertArrayNotHasKey('milliseconds of processor', $counts->all);
        $this->assertSame(12.0, $counts->one['tool tasks_index']['queries']);
        $this->assertStringNotContainsString('Hooks.php', (string) json_encode($base->recordings));
        $this->assertNull($base->countsOf('another'));
    }

    public function test_an_accepted_increase_passes_with_its_reason_in_the_file(): void
    {
        $base = new ReplayBase([])->withPlays('made-up', [$this->madeUpPlay()]);
        $play = $this->madeUpPlay(queries: 130);

        $changed = $base->withAccepted('made-up', $play, 'tool tasks_index', 'it reads the tags too');

        $this->assertFalse(new ReplayVerdict($play, $base->countsOf('made-up'))->passed());
        $this->assertTrue(new ReplayVerdict($play, $changed->countsOf('made-up'))->passed());
        $this->assertSame('it reads the tags too', $changed->recordings['made-up']['accepted'][0]['why']);
    }

    public function test_a_kind_the_last_play_has_not_is_refused(): void
    {
        $base = new ReplayBase([])->withPlays('made-up', [$this->madeUpPlay()]);

        $this->expectException(InvalidArgumentException::class);

        $base->withAccepted('made-up', $this->madeUpPlay(), 'tool nothing', 'why');
    }
}
