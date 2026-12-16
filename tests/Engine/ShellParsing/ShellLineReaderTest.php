<?php

declare(strict_types=1);

namespace Tests\Engine\ShellParsing;

use App\Engine\Shell\Parsing\Dto\CommandSegment;
use App\Engine\Shell\Parsing\Dto\ShellLine;
use App\Engine\Shell\Parsing\Enums\LineOutcome;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\ShellLineReader;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(ShellLineReader::class)]
final class ShellLineReaderTest extends EngineTestCase
{
    /**
     * The cases.
     */
    private const string CASES = __DIR__.'/../Fixtures/ShellCorpus/cases.jsonl';

    /**
     * The shown differences.
     */
    private const int SHOWN_DIFFERENCES = 25;

    public function test_every_case_reads_with_its_frozen_outcome_and_segments(): void
    {
        $reader = $this->app->make(ShellLineReader::class);
        $differences = [];

        foreach ($this->cases() as $case) {
            $dialect = ShellDialect::from($case['dialect']);
            $line = $reader->read($case['source'], $dialect);
            $wanted = $this->expectationOf($case['expected']);
            $read = $this->resultOf($line);

            if ($read !== $wanted) {
                $differences[] = json_encode($case['source']).' expected '.json_encode($wanted).' read '.json_encode($read);
            }
        }

        $shown = array_slice($differences, 0, self::SHOWN_DIFFERENCES);

        $this->assertSame([], $shown, count($differences).' cases read differently.');
    }

    /**
     * Every case of the corpus, as decoded JSON.
     *
     * @return list<array<string, mixed>>
     */
    private function cases(): array
    {
        $lines = file(self::CASES, FILE_IGNORE_NEW_LINES) ?: [];

        return array_map(json_decode(...), $lines, array_fill(0, count($lines), true));
    }

    /**
     * What a case expects: its outcome, and its segments sorted by start when it is complete.
     *
     * @param  array<string, mixed>  $expected
     * @return array<string, mixed>
     */
    private function expectationOf(array $expected): array
    {
        if ($expected['outcome'] !== LineOutcome::Complete->value) {
            return [
                'outcome' => $expected['outcome'],
            ];
        }

        $segments = array_map($this->spanPair(...), $expected['segments']);

        sort($segments);

        return [
            'outcome' => $expected['outcome'],
            'segments' => $segments,
        ];
    }

    /**
     * What the reader made of a line, in the shape of an expectation.
     *
     * @param  ShellLine  $line
     * @return array<string, mixed>
     */
    private function resultOf(ShellLine $line): array
    {
        if ($line->outcome->isNot(LineOutcome::Complete)) {
            return [
                'outcome' => $line->outcome->value,
            ];
        }

        $segments = array_map($this->segmentPair(...), $line->segments);

        sort($segments);

        return [
            'outcome' => $line->outcome->value,
            'segments' => $segments,
        ];
    }

    /**
     * A frozen span as a start and end pair.
     *
     * @param  array{start: int, end: int}  $span
     * @return array{int, int}
     */
    private function spanPair(array $span): array
    {
        return [
            $span['start'],
            $span['end'],
        ];
    }

    /**
     * A segment's span as a start and end pair.
     *
     * @param  CommandSegment  $segment
     * @return array{int, int}
     */
    private function segmentPair(CommandSegment $segment): array
    {
        return [
            $segment->span->start,
            $segment->span->end,
        ];
    }
}
