<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos;

use App\Deprecated\Access\Dtos\ClassFact;
use App\Deprecated\Processes\Dtos\ShellTree;
use App\Deprecated\Processes\Dtos\WaitDecision;
use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Shell\Data\ClassificationSummaryData;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Enums\ShellClass;
use App\Deprecated\Shell\Enums\ShellType;
use App\Deprecated\Shell\Enums\WaitPolicy;
use Spatie\LaravelData\Dto;
use App\Deprecated\Shell\Dtos\SegmentClassification;

/**
 * The classification of one shell tree: every executable segment with its facts, and the
 * facts the shell syntax gives by itself, a redirect's or a background job's, which belong to no segment's program. The
 * classes a command needs are the union of all of them, each traceable to the facts that gave it.
 *
 * @deprecated
 */
final class Classification extends Dto
{
    /**
     * @param  list<SegmentClassification>  $segments
     * @param  list<ClassFact>  $syntaxFacts
     */
    public function __construct(
        public readonly ShellTree $tree,
        public readonly array $segments,
        public readonly array $syntaxFacts,
    ) {}

    public function requiredClasses(): ShellClassSet
    {
        return ShellClassSet::of(...array_map(fn (ClassFact $fact) => $fact->class, $this->facts()));
    }

    /**
     * Every class fact of the command, the segments' first and then the syntax's, which say where each required class
     * comes from.
     *
     * @return list<ClassFact>
     */
    public function facts(): array
    {
        $factLists = array_map(fn (SegmentClassification $segment) => $segment->facts, $this->segments);
        $segmentFacts = array_merge(...$factLists);

        return [
            ...$segmentFacts,
            ...$this->syntaxFacts,
        ];
    }

    /**
     * Timed only when every segment's rule is timed and no syntax, such as a redirect, holds the command; otherwise held
     * by the first segment or syntax in the tree that is not, so the order of the segments never changes the decision.
     */
    public function waitDecision(): WaitDecision
    {
        $holds = $this->foregroundHolds();

        if (! $this->hasSegments()) {
            return WaitDecision::heldBy(0, 'segment:none');
        }

        if (! $this->hasBlockedSegments($holds)) {
            return WaitDecision::timed();
        }

        ksort($holds);

        $first = array_key_first($holds);

        return WaitDecision::heldBy($first, $holds[$first]);
    }

    /**
     * The operation of each segment that is a test, check or build, by its node, as its rule and reader name it.
     *
     * @return array<int, string>
     */
    public function verifiedOperations(): array
    {
        $operations = [];

        foreach ($this->segments as $segment) {
            if ($this->hasContracts($segment)) {
                $operations[$segment->node] = $segment->contracts[0]->operation;
            }
        }

        return $operations;
    }

    /**
     * Whether a segment is a test or check, which waits for the end of its plan phase.
     */
    public function hasVerification(): bool
    {
        return array_any(
            $this->segments,
            fn (SegmentClassification $segment) => $segment->purpose === ShellType::Verification,
        );
    }

    public function isKnown(): bool
    {
        return $this->unresolved() === [];
    }

    /**
     * Whether every segment may run, known or as an unknown command its agent classifies afterwards.
     */
    public function isRunnable(): bool
    {
        return array_all($this->segments, $this->isRunnableSegment(...));
    }

    private function isRunnableSegment(SegmentClassification $segment): bool
    {
        return $segment->isRunnable();
    }

    /**
     * @return list<UnresolvedFact>
     */
    public function unresolved(): array
    {
        $unresolved = array_map(fn (SegmentClassification $segment) => $segment->unresolved, $this->segments);

        return array_merge(...$unresolved);
    }

    /**
     * Whether the command changes files, or could: an unknown command counts as one that does, and so does one that
     * needs a file-changing class.
     */
    public function changesFiles(): bool
    {
        return ! $this->isKnown() || $this->hasFileChangeClass();
    }

    /**
     * The classification as plain data, as the corpus freezes it and an evidence digest hashes it.
     */
    public function summary(): ClassificationSummaryData
    {
        return ClassificationSummaryData::from([
            'isKnown' => $this->isKnown(),
            'classes' => $this->requiredClasses()->values(),
            'segments' => array_map(fn (SegmentClassification $segment) => $segment->summary(), $this->segments),
        ]);
    }

    /**
     * The facts of one segment: its own, and those of the syntax inside it, such as a redirect that writes a file.
     *
     * @return list<ClassFact>
     */
    public function factsOf(SegmentClassification $segment): array
    {
        $syntaxFacts = array_filter(
            $this->syntaxFacts,
            fn (ClassFact $fact) => $this->isWithin($fact->node, $segment->node),
        );

        return [
            ...$segment->facts,
            ...array_values($syntaxFacts),
        ];
    }

    /**
     * The classes one segment needs, its syntax included.
     */
    public function classesOf(SegmentClassification $segment): ShellClassSet
    {
        $classes = array_map(fn (ClassFact $fact) => $fact->class, $this->factsOf($segment));

        return ShellClassSet::of(...$classes);
    }

    /**
     * A segment's words as an argv; a word only known when it runs is empty here.
     *
     * @return list<string>
     */
    public function argvOf(SegmentClassification $segment): array
    {
        return array_map(fn (Word $word) => (string) $word->literal(), $segment->nodeIn($this->tree)->words);
    }

    private function isWithin(int $nodeId, int $ancestorId): bool
    {
        $node = $this->tree->node($nodeId);

        while ($node->id !== $ancestorId && ! $node->isRoot) {
            $node = $this->tree->node($node->parent);
        }

        return $node->id === $ancestorId;
    }

    private function hasFileChangeClass(): bool
    {
        return array_any(
            $this->requiredClasses()->classes,
            fn (ShellClass $class) => $class->isFileChange(),
        );
    }

    /** @return array<int, string> */
    private function foregroundHolds(): array
    {
        $holds = [];

        foreach ($this->segments as $segment) {
            if ($segment->wait === WaitPolicy::Foreground) {
                $holds[$segment->node] = $segment->holdReason();
            }
        }

        foreach ($this->syntaxFacts as $fact) {
            $holds[$fact->node] ??= $fact->origin->reference();
        }

        return $holds;
    }

    /** @phpstan-assert-if-true !array{} $this->segments */
    private function hasSegments(): bool
    {
        return $this->segments !== [];
    }

    /**
     * @param  array<array-key, mixed>  $holds
     *
     * @phpstan-assert-if-true !array{} $holds
     */
    private function hasBlockedSegments(array $holds): bool
    {
        return $holds !== [];
    }

    private function hasContracts(SegmentClassification $segment): bool
    {
        return $segment->contracts !== [];
    }
}
