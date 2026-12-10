<?php

declare(strict_types=1);

namespace App\Deprecated\Processes;

use App\Deprecated\Access\Dtos\ClassFact;
use App\Deprecated\Access\Dtos\ShellNode;
use App\Agents\Dtos\CommandSegment;
use App\Deprecated\Bus\Contracts\CommandClassifier;
use App\Deprecated\Processes\Contracts\ShellCommandParser as ShellCommandParserContract;
use App\Deprecated\Processes\Dtos\ExecutionContext;
use App\Deprecated\Processes\Dtos\ShellCommand;
use App\Deprecated\Processes\Dtos\ShellTree;
use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Processes\Enums\SegmentJoin;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Shell\Dtos\Classification;
use App\Deprecated\Shell\Dtos\SegmentClassification;
use App\Deprecated\Shell\Enums\NodeType;
use App\Deprecated\Shell\Enums\ParseOutcome;
use App\Deprecated\Shell\Enums\ShellEffect;
use App\Deprecated\Shell\Enums\ShellType;
use App\Deprecated\Support\Syntax\TreeParser;

/**
 * Reads a shell line through the syntax tree and the classifier: each executable segment gets its program, arguments,
 * effect and type. It reads only the line, so no flag can make a command look safe, and a word known only at run time
 * leaves the line not fully read.
 *
 * @deprecated
 */
final readonly class ShellCommandParser implements ShellCommandParserContract
{
    public function __construct(private TreeParser $syntax, private CommandClassifier $classifier) {}

    public function parse(string $line, ShellDialect $dialect): ShellCommand
    {
        $tree = $this->syntax->parse($line, $dialect);

        if (! $tree->outcome->isComplete()) {
            return new ShellCommand($line, $dialect, $tree->outcome, []);
        }

        $folder = (string) getcwd();
        $classification = $this->classifier->classify($tree, new ExecutionContext($dialect, $folder, $folder));

        $segments = array_map(
            fn (SegmentClassification $segment) => $this->segmentOf($tree, $classification, $segment),
            $classification->segments,
        );

        $hasBackgroundJob = array_any($tree->nodes, fn (ShellNode $node) => $node->type === NodeType::Background);

        return new ShellCommand($line, $dialect, $this->outcomeOf($tree), $segments, $hasBackgroundJob);
    }

    /**
     * A line with a word only known when it runs is not fully read; an unknown program is read, but unknown.
     */
    private function outcomeOf(ShellTree $tree): ParseOutcome
    {
        $dynamic = array_any(
            $tree->executableSegments(),
            $this->hasExpansion(...),
        );

        if ($dynamic) {
            return ParseOutcome::DynamicExpansion;
        }

        return ParseOutcome::Complete;
    }

    private function segmentOf(
        ShellTree $tree,
        Classification $classification,
        SegmentClassification $segment,
    ): CommandSegment {
        $argv = $classification->argvOf($segment);
        $arguments = array_slice($argv, 1);
        $effect = $this->effectOf($classification, $segment);
        $join = $this->joinAfter($tree, $tree->node($segment->node));

        return new CommandSegment(
            $segment->program === null ? '' : $segment->program->original,
            $arguments,
            $effect,
            $segment->isKnown() ? $segment->purpose : ShellType::Unknown,
            $segment->isKnown() && $segment->isTestOrBuild(),
            $join,
        );
    }

    /**
     * How the segment joins the command after it: the list operator of the nearest list in which it is not the last
     * command; the line's last command ends it.
     */
    private function joinAfter(ShellTree $tree, ShellNode $node): SegmentJoin
    {
        $current = $node;

        while (! $current->isRoot) {
            $parent = $tree->node($current->parent);
            $join = $parent->type->segmentJoin();

            if ($this->hasFollowingJoinedCommand($join, $parent, $current)) {
                return $join;
            }

            $current = $parent;
        }

        return SegmentJoin::End;
    }

    /**
     * An unknown segment may do anything; a known one changes files when its own classes do, or when the syntax inside it
     * does, such as a redirect that writes.
     */
    private function effectOf(Classification $classification, SegmentClassification $segment): ShellEffect
    {
        if (! $segment->isKnown()) {
            return ShellEffect::Unknown;
        }

        $facts = $classification->factsOf($segment);

        $changesFiles = array_any(
            $facts,
            fn (ClassFact $fact) => $fact->class->isFileChange(),
        );

        if ($changesFiles) {
            return ShellEffect::ChangesFiles;
        }

        return ShellEffect::ReadsOnly;
    }

    private function isLastChild(ShellNode $parent, ShellNode $node): bool
    {
        return $parent->children !== [] && $parent->children[count($parent->children) - 1] === $node->id;
    }

    private function hasExpansion(ShellNode $segment): bool
    {
        return array_any($segment->words, fn (Word $word) => $word->hasExpansion());
    }

    /** @phpstan-assert-if-true !=null $join */
    private function hasFollowingJoinedCommand(
        SegmentJoin|null $join,
        ShellNode $parent,
        ShellNode $current,
    ): bool {
        return $join !== null && ! $this->isLastChild($parent, $current);
    }
}
