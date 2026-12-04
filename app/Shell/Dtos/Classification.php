<?php

declare(strict_types=1);

namespace App\Shell\Dtos;

use App\Access\Dtos\ClassFact;
use App\Processes\Data\ShellTree;
use App\Processes\Data\Word;
use App\Processes\Dtos\WaitDecision;
use App\Shell\Data\ClassificationSummaryData;
use App\Shell\Data\ShellClassSet;
use App\Shell\Enums\ShellClass;
use App\Shell\Enums\ShellType;
use App\Shell\Enums\WaitPolicy;
use Spatie\LaravelData\Dto;

/**
 * The classification of one shell tree: every executable part with its facts, and the
 * facts the shell syntax gives by itself, a redirect's or a background job's, which belong to no part's program. The
 * classes a command needs are the union of all of them, each traceable to the facts that gave it.
 */
final class Classification extends Dto
{
    /**
     * @param  list<PartClassification>  $parts
     * @param  list<ClassFact>  $syntaxFacts
     */
    public function __construct(
        public readonly ShellTree $tree,
        public readonly array $parts,
        public readonly array $syntaxFacts,
    ) {}

    public function requiredClasses(): ShellClassSet
    {
        return ShellClassSet::of(...array_map(fn (ClassFact $fact) => $fact->class, $this->facts()));
    }

    /**
     * Every class fact of the command, the parts' first and then the syntax's, which say where each required class
     * comes from.
     *
     * @return list<ClassFact>
     */
    public function facts(): array
    {
        $partFacts = array_merge(...array_map(fn (PartClassification $part) => $part->facts, $this->parts));

        return [
            ...$partFacts,
            ...$this->syntaxFacts,
        ];
    }

    /**
     * The facts that give one class.
     *
     * @return list<ClassFact>
     */
    public function factsFor(ShellClass $class): array
    {
        return array_values(array_filter($this->facts(), fn (ClassFact $fact) => $fact->class === $class));
    }

    /**
     * Timed only when every part's rule is timed and no syntax, such as a redirect, holds the command; otherwise held
     * by the first part or syntax in the tree that is not, so the order of the parts never changes the decision.
     */
    public function waitDecision(): WaitDecision
    {
        $holds = [];

        foreach ($this->parts as $part) {
            if ($part->wait === WaitPolicy::Foreground) {
                $holds[$part->node] = $part->holdReason();
            }
        }

        foreach ($this->syntaxFacts as $fact) {
            $holds[$fact->node] ??= $fact->origin->reference();
        }

        if ($this->parts === []) {
            return WaitDecision::heldBy(0, 'part:none');
        }

        if ($holds === []) {
            return WaitDecision::timed();
        }

        ksort($holds);

        return WaitDecision::heldBy(array_key_first($holds), $holds[array_key_first($holds)]);
    }

    /**
     * The operation of each part that is a test, check or build, by its node, as its rule and reader name it.
     *
     * @return array<int, string>
     */
    public function verifiedOperations(): array
    {
        $operations = [];

        foreach ($this->parts as $part) {
            if ($part->contracts !== []) {
                $operations[$part->node] = $part->contracts[0]->operation;
            }
        }

        return $operations;
    }

    /**
     * Whether a part is a test or check, which waits for the end of its plan phase.
     */
    public function hasVerification(): bool
    {
        return array_any(
            $this->parts,
            fn (PartClassification $part) => $part->purpose === ShellType::Verification,
        );
    }

    public function isKnown(): bool
    {
        return $this->unresolved() === [];
    }

    /**
     * Whether every part may run, known or as an unknown command its agent classifies afterwards.
     */
    public function isRunnable(): bool
    {
        return array_all($this->parts, $this->isRunnablePart(...));
    }

    private function isRunnablePart(PartClassification $part): bool
    {
        return $part->isRunnable();
    }

    /**
     * @return list<UnresolvedFact>
     */
    public function unresolved(): array
    {
        return array_merge(...array_map(fn (PartClassification $part) => $part->unresolved, $this->parts));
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
            'parts' => array_map(fn (PartClassification $part) => $part->summary(), $this->parts),
        ]);
    }

    /**
     * The facts of one part: its own, and those of the syntax inside it, such as a redirect that writes a file.
     *
     * @return list<ClassFact>
     */
    public function factsOf(PartClassification $part): array
    {
        $syntaxFacts = array_filter(
            $this->syntaxFacts,
            fn (ClassFact $fact) => $this->isWithin($fact->node, $part->node),
        );

        return [
            ...$part->facts,
            ...array_values($syntaxFacts),
        ];
    }

    /**
     * The classes one part needs, its syntax included.
     */
    public function classesOf(PartClassification $part): ShellClassSet
    {
        $classes = array_map(fn (ClassFact $fact) => $fact->class, $this->factsOf($part));

        return ShellClassSet::of(...$classes);
    }

    /**
     * A part's words as an argv; a word only known when it runs is empty here.
     *
     * @return list<string>
     */
    public function argvOf(PartClassification $part): array
    {
        return array_map(fn (Word $word) => (string) $word->literal(), $part->nodeIn($this->tree)->words);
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
}
