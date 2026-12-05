<?php

declare(strict_types=1);

namespace App\Bus\Classification;

use App\Access\Dtos\ClassFact;
use App\Processes\Dtos\ProgramIdentity;
use App\Shell\Dtos\SegmentClassification;
use App\Shell\Dtos\UnresolvedFact;
use App\Shell\Enums\ShellType;

/**
 * Joins what a wrapper does by itself with what its child command does, on the wrapper's node: the facts and
 * unresolved facts of both, and the child's purpose unless something is unresolved.
 */
final readonly class WrapperChildFacts
{
    /**
     * @param  list<ClassFact>  $ownedFacts
     * @param  list<UnresolvedFact>  $declaredUnresolved
     * @param  list<SegmentClassification>  $children
     */
    public static function join(
        int $node,
        ProgramIdentity $wrapper,
        array $ownedFacts,
        array $declaredUnresolved,
        array $children,
    ): SegmentClassification {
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

        return new SegmentClassification(
            $node,
            $facts,
            $unresolved,
            $unresolved === [] ? $purpose : ShellType::Unknown,
            $wrapper,
            $contracts,
        );
    }
}
