<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Processes;

use App\Deprecated\Access\Dtos\ShellNode;
use App\Deprecated\Bus\Contracts\CommandClassifier;
use App\Deprecated\Processes\Dtos\ExecutionContext;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Shell\Enums\ParseOutcome;
use App\Deprecated\Support\Syntax\TreeParser;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Processes\ShellCorpusCase;
use Tests\Deprecated\Support\Processes\ShellCorpusManifest;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\TestCase;

/**
 * Every case of the portable shell corpus goes through the container's TreeParser and must read as its frozen
 * expectation says: the outcome, and for a complete line the span of every command it runs. The fixture's files must match the manifest's hashes, so an expectation cannot change unnoticed.
 */
#[TestsMachinery(TreeParser::class)]
final class TreeParserShellCorpusTest extends TestCase
{
    use RefreshHookDatabase;

    private const string DIFFER = '%d cases differ from their frozen expectation';

    private const string CLASSIFY_DIFFERENTLY = '%d cases classify differently from their frozen expectation';

    private const string CORPUS = __DIR__.'/../../Fixtures/Processes/ShellCorpus';

    private const int SHOWN_DIFFERENCES = 40;

    public function test_the_fixture_matches_its_manifest(): void
    {
        $manifest = $this->manifest();

        $this->assertSame(1, $manifest->schemaVersion);

        foreach ($manifest->fixtures as $name => $digest) {
            $actual = hash_file('sha256', self::CORPUS.'/'.$name);
            $this->assertSame(
                $digest,
                $actual,
                $name,
            );
        }

        $cases = $this->cases();
        $this->assertSame($manifest->counts->cases, count($cases));
        $this->assertSame(
            $manifest->counts->inputs,
            array_sum(array_map(fn (ShellCorpusCase $case) => count($case->origins), $cases)),
        );
    }

    public function test_every_case_reads_as_its_frozen_expectation(): void
    {
        $syntax = $this->app->make(TreeParser::class);
        $differences = [];

        foreach ($this->cases() as $case) {
            $expected = $case->expected;
            $tree = $syntax->parse($case->source, $case->dialect);

            $actual = ['outcome' => $tree->outcome->value];

            if ($tree->outcome === ParseOutcome::Complete) {
                $sortedSegments = $this->sortedSegments($tree->executableSegments());
                $actual['segments'] = array_map(
                    fn (ShellNode $node) => ['start' => $node->range->start, 'end' => $node->range->end],
                    $sortedSegments,
                );
            }

            $wanted = ['outcome' => $expected->outcome];

            if ($expected->isComplete()) {
                $wanted['segments'] = $expected->sortedSegments();
            }

            if ($actual !== $wanted) {
                $differences[] = $case->id.' '.json_encode(
                    $case->source,
                ).' expected '.json_encode($wanted).' read '.json_encode($actual);
            }
        }

        $this->assertSame(
            [],
            array_slice($differences, 0, self::SHOWN_DIFFERENCES),
            sprintf(self::DIFFER, count($differences)),
        );
    }

    #[TimeLimit(15, 'It classifies all 1,591 complete corpus cases with the real classifier.')]
    public function test_every_complete_case_classifies_as_its_frozen_expectation(): void
    {
        $syntax = $this->app->make(TreeParser::class);
        $classifier = $this->app->make(CommandClassifier::class);
        $context = new ExecutionContext(ShellDialect::Bash, '/work', '/work');
        $differences = [];

        foreach ($this->cases() as $case) {
            if (! $case->expected->isComplete()) {
                continue;
            }

            $parse = $syntax->parse($case->source, $case->dialect);
            $actual = $classifier->classify(
                $parse,
                $context,
            )->summary()->toArray();

            if ($actual !== $case->expected->classification) {
                $differences[] = $case->id.' expected '.json_encode(
                    $case->expected->classification,
                ).' classified '.json_encode($actual);
            }
        }

        $this->assertSame(
            [],
            array_slice($differences, 0, self::SHOWN_DIFFERENCES),
            sprintf(self::CLASSIFY_DIFFERENTLY, count($differences)),
        );
    }

    /**
     * @param  list<ShellNode>  $segments
     * @return list<ShellNode>
     */
    private function sortedSegments(array $segments): array
    {
        usort(
            $segments,
            fn (ShellNode $first, ShellNode $second) => [$first->range->start, $first->range->end] <=> [
                $second->range->start,
                $second->range->end,
            ],
        );

        return $segments;
    }

    private function manifest(): ShellCorpusManifest
    {
        return ShellCorpusManifest::from((string) file_get_contents(self::CORPUS.'/manifest.json'));
    }

    /**
     * @return list<ShellCorpusCase>
     */
    private function cases(): array
    {
        return ShellCorpusCase::collect(file(self::CORPUS.'/cases.jsonl', FILE_IGNORE_NEW_LINES) ?: []);
    }
}
