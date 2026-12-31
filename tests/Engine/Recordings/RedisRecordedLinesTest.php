<?php

declare(strict_types=1);

namespace Tests\Engine\Recordings;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Recordings\Data\RecordedMessageData;
use App\Engine\Recordings\Enums\RecordedType;
use App\Engine\Recordings\RedisRecordedLines;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Override;
use Tests\Engine\Fixtures\BoxStocked;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The lines against a real Redis.
 */
#[TestSubject(RedisRecordedLines::class)]
final class RedisRecordedLinesTest extends EngineTestCase
{
    private string $recordingId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->recordingId = 'test-'.Str::random();

        $this->beforeApplicationDestroyed(fn () => Redis::connection('cache')->del([
            "recording:{$this->recordingId}:lines",
            "recording:{$this->recordingId}:number",
        ]));
    }

    public function test_the_lines_of_two_programs_come_out_whole_in_the_order_of_their_numbers(): void
    {
        $first = $this->app->make(RedisRecordedLines::class);
        $second = $this->app->make(RedisRecordedLines::class);

        $given = [
            $first->add($this->recordingId, $this->line('A “word” and a bell '."\u{7}")),
            $second->add($this->recordingId, $this->line('Two')),
            $first->add($this->recordingId, $this->line('Three')),
        ];

        $taken = array_map(fn (): RecordedMessageData => $first->take($this->recordingId, 1)->get(), $given);

        $this->assertSame([1, 2, 3], $given);
        $this->assertSame($given, array_column($taken, 'number'));
        $this->assertEquals($this->line('A “word” and a bell '."\u{7}")->withNumber(1), $taken[0]);
    }

    public function test_waiting_ends_without_a_line_and_lines_nobody_takes_go_by_themselves(): void
    {
        $lines = $this->app->make(RedisRecordedLines::class);

        $this->assertInstanceOf(None::class, $lines->take($this->recordingId, 1));

        $lines->add($this->recordingId, $this->line('One'));

        $this->assertGreaterThan(0, Redis::connection('cache')->ttl("recording:{$this->recordingId}:lines"));
        $this->assertGreaterThan(0, Redis::connection('cache')->ttl("recording:{$this->recordingId}:number"));
    }

    private function line(string $label): RecordedMessageData
    {
        return new RecordedMessageData(
            0,
            CarbonImmutable::parse('2027-01-01T10:00:00+00:00'),
            RecordedType::Event,
            BoxStocked::class,
            ['label' => $label],
            new Some(4),
            new None(),
            new Some("O:3:\"Box\":1:{s:6:\"\0Box\0id\";}"),
        );
    }
}
