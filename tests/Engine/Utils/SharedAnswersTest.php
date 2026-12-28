<?php

declare(strict_types=1);

namespace Tests\Engine\Utils;

use App\Engine\Options\Some;
use App\Engine\Utils\SharedAnswers;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SharedAnswers::class)]
final class SharedAnswersTest extends EngineTestCase
{
    /**
     * How often the answer was read.
     */
    private int $reads = 0;

    public function test_those_who_ask_after_one_another_share_one_read_until_its_time_is_over(): void
    {
        $this->assertSame('read 1', $this->askFor('commit'));
        $this->assertSame('read 1', $this->askFor('commit'));
        $this->assertSame('read 2', $this->askFor('another'));

        $this->travel(11)->seconds();

        $this->assertSame('read 3', $this->askFor('commit'));
    }

    public function test_one_who_asks_while_another_reads_gets_what_that_one_found(): void
    {
        Cache::put('commit:reading', true, 60);
        Sleep::fake();

        Sleep::whenFakingSleep(static function (): void {
            Cache::put('commit', 'found', 60);
            Cache::forget('commit:reading');
        });

        $this->assertSame('found', $this->askFor('commit'));
        $this->assertSame(0, $this->reads);
        Sleep::assertSleptTimes(1);
    }

    public function test_an_answer_that_does_not_count_for_others_is_read_again(): void
    {
        $answers = $this->app->make(SharedAnswers::class);
        $isKept = new Some(static fn (string $answer): bool => $answer !== 'read 1');

        $this->assertSame('read 1', $answers->remember('commit', 10, 60, $this->read(...), $isKept));
        $this->assertSame('read 2', $answers->remember('commit', 10, 60, $this->read(...), $isKept));
        $this->assertSame('read 2', $answers->remember('commit', 10, 60, $this->read(...), $isKept));
    }

    /**
     * The answer under the key, which counts for ten seconds.
     */
    private function askFor(string $key): string
    {
        return $this->app->make(SharedAnswers::class)->remember($key, 10, 60, $this->read(...));
    }

    /**
     * A new answer that says how many were read.
     */
    private function read(): string
    {
        $this->reads++;

        return "read {$this->reads}";
    }
}
