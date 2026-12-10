<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Dtos;

use App\Deprecated\Access\Dtos\ClassFact;
use App\Deprecated\Access\Dtos\ShellNode;
use App\Agents\Dtos\AgentText;
use App\Deprecated\Processes\Declarations\Data\VerificationContract;
use App\Deprecated\Processes\Dtos\ProgramIdentity;
use App\Deprecated\Processes\Dtos\ShellTree;
use App\Deprecated\Shell\Data\SegmentSummaryData;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Enums\OutputRequirement;
use App\Deprecated\Shell\Enums\ShellType;
use App\Deprecated\Shell\Enums\UnresolvedType;
use App\Deprecated\Shell\Enums\WaitPolicy;
use Spatie\LaravelData\Dto;
use App\Deprecated\Shell\Dtos\UnresolvedFact;

/**
 * What one executable segment of a tree may do: its class facts, what could not be placed, and its workflow purpose.
 *
 * @deprecated
 */
final class SegmentClassification extends Dto
{
    /**
     * @param  list<ClassFact>  $facts
     * @param  list<UnresolvedFact>  $unresolved
     * @param  ProgramIdentity|null  $program  null for a segment with no program word, or one known only at run time
     * @param  list<VerificationContract>  $contracts  the contract of a test, check or build the segment runs
     * @param  WaitPolicy  $wait  its matched rule's, and foreground for a segment no rule gave
     */
    public function __construct(
        public readonly int $node,
        public readonly array $facts,
        public readonly array $unresolved,
        public readonly ShellType $purpose,
        public readonly ProgramIdentity|null $program = null,
        public readonly array $contracts = [],
        public readonly WaitPolicy $wait = WaitPolicy::Foreground,
    ) {}

    /**
     * Whether the segment runs a build, or a test by a test runner's own contract; a check or a custom command is neither.
     */
    public function isTestOrBuild(): bool
    {
        return $this->purpose === ShellType::Build
            || $this->runsTests();
    }

    /**
     * Why the segment keeps its command in the foreground: the rule that gave it, or the program no rule placed.
     */
    public function holdReason(): string
    {
        if ($this->hasFacts()) {
            return $this->facts[0]->origin->reference();
        }

        if ($this->program === null) {
            return 'segment:unresolved';
        }

        return "segment:{$this->program->family}";
    }

    /**
     * The segment's own node in the tree it was classified from.
     */
    public function nodeIn(ShellTree $tree): ShellNode
    {
        return $tree->node($this->node);
    }

    public function classes(): ShellClassSet
    {
        return ShellClassSet::of(...array_map(fn (ClassFact $fact) => $fact->class, $this->facts));
    }

    public function isKnown(): bool
    {
        return $this->unresolved === [];
    }

    /**
     * Whether the segment may run, known or as an unknown command its agent classifies afterwards.
     */
    public function isRunnable(): bool
    {
        return array_all($this->unresolved, $this->isRunnableFact(...));
    }

    private function isRunnableFact(UnresolvedFact $fact): bool
    {
        return $fact->type->isRunnable();
    }

    public function outputRequirement(): OutputRequirement
    {
        return $this->purpose->outputRequirement();
    }

    /**
     * The segment as plain data: its program, purpose, unresolved reasons and contract tools.
     */
    public function summary(): SegmentSummaryData
    {
        return SegmentSummaryData::from([
            'program' => $this->program?->family,
            'purpose' => $this->purpose->value,
            'unresolved' => array_map(fn (UnresolvedFact $fact) => $fact->type->value, $this->unresolved),
            'tools' => array_map(
                fn (VerificationContract $contract) => $contract->tool->value,
                $this->contracts,
            ),
        ]);
    }

    private function runsTests(): bool
    {
        return array_any($this->contracts, fn (VerificationContract $contract) => $contract->tool->runsTests());
    }

    /** @phpstan-assert-if-true !array{} $this->facts */
    private function hasFacts(): bool
    {
        return $this->facts !== [];
    }

    public static function unknown(
        int $node,
        ProgramIdentity $program,
        UnresolvedType $type,
        AgentText $reason,
    ): self {
        return new self(
            $node,
            [],
            [new UnresolvedFact($type, $node, $reason)],
            ShellType::Unknown,
            $program,
        );
    }

    /**
     * @param  list<ClassFact>  $ownedFacts
     * @param  list<UnresolvedFact>  $declaredUnresolved
     * @param  list<SegmentClassification>  $children
     */
    public static function ofWrapperChild(
        int $node,
        ProgramIdentity $wrapper,
        array $ownedFacts,
        array $declaredUnresolved,
        array $children,
    ): self {
        $facts = $ownedFacts;
        $unresolved = $declaredUnresolved;
        $purpose = ShellType::Ordinary;
        $contracts = [];

        foreach ($children as $child) {
            $contracts = [
                ...$contracts,
                ...$child->contracts,
            ];

            $facts = [
                ...$facts,
                ...array_map(
                    fn (ClassFact $fact) => new ClassFact(
                        $fact->class,
                        $node,
                        $fact->origin,
                        "Its child {$child->program?->family}: {$fact->reason}",
                    ),
                    $child->facts,
                ),
            ];

            $unresolved = [
                ...$unresolved,
                ...array_map(
                    fn (UnresolvedFact $fact) => new UnresolvedFact($fact->type, $node, $fact->reason),
                    $child->unresolved,
                ),
            ];

            $purpose = $purpose === ShellType::Ordinary ? $child->purpose : $purpose;
        }

        return new self(
            $node,
            $facts,
            $unresolved,
            $unresolved === [] ? $purpose : ShellType::Unknown,
            $wrapper,
            $contracts,
        );
    }
}
