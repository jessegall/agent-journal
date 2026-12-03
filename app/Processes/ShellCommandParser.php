<?php

declare(strict_types=1);

namespace App\Processes;

use App\Access\Data\ShellNode;
use App\Access\Dtos\ClassFact;
use App\Agents\Dtos\CommandPart;
use App\Bus\Contracts\CommandClassifier;
use App\Processes\Contracts\ShellCommandParser as ShellCommandParserContract;
use App\Processes\Data\ShellTree;
use App\Processes\Data\Word;
use App\Processes\Dtos\ExecutionContext;
use App\Processes\Dtos\ShellCommand;
use App\Processes\Enums\PartJoin;
use App\Processes\Enums\ShellDialect;
use App\Shell\Dtos\Classification;
use App\Shell\Dtos\PartClassification;
use App\Shell\Enums\NodeType;
use App\Shell\Enums\ParseOutcome;
use App\Shell\Enums\ShellEffect;
use App\Shell\Enums\ShellType;
use App\Support\Syntax\TreeParser;

/**
 * Reads a shell line through the syntax tree and the classifier: each executable part gets its program, arguments,
 * effect and type. It reads only the line, so no flag can make a command look safe, and a word known only at run time
 * leaves the line not fully read.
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

        $parts = array_map(
            fn (PartClassification $part) => $this->partOf($tree, $classification, $part),
            $classification->parts,
        );

        $hasBackgroundJob = array_any($tree->nodes, fn (ShellNode $node) => $node->type === NodeType::Background);

        return new ShellCommand($line, $dialect, $this->outcomeOf($tree), $parts, $hasBackgroundJob);
    }

    /**
     * A line with a word only known when it runs is not fully read; an unknown program is read, but unknown.
     */
    private function outcomeOf(ShellTree $tree): ParseOutcome
    {
        $dynamic = array_any(
            $tree->executableParts(),
            $this->hasExpansion(...),
        );

        if ($dynamic) {
            return ParseOutcome::DynamicExpansion;
        }

        return ParseOutcome::Complete;
    }

    private function partOf(ShellTree $tree, Classification $classification, PartClassification $part): CommandPart
    {
        $argv = $classification->argvOf($part);
        $arguments = array_slice($argv, 1);
        $effect = $this->effectOf($classification, $part);
        $join = $this->joinAfter($tree, $tree->node($part->node));

        return new CommandPart(
            $part->program === null ? '' : $part->program->original,
            $arguments,
            $effect,
            $part->isKnown() ? $part->purpose : ShellType::Unknown,
            $part->isKnown() && $part->isTestOrBuild(),
            $join,
        );
    }

    /**
     * How the part joins the command after it: the list operator of the nearest list in which it is not the last
     * command; the line's last command ends it.
     */
    private function joinAfter(ShellTree $tree, ShellNode $node): PartJoin
    {
        $current = $node;

        while (! $current->isRoot) {
            $parent = $tree->node($current->parent);
            $join = $parent->type->partJoin();

            if ($join !== null && ! $this->isLastChild($parent, $current)) {
                return $join;
            }

            $current = $parent;
        }

        return PartJoin::End;
    }

    /**
     * An unknown part may do anything; a known one changes files when its own classes do, or when the syntax inside it
     * does, such as a redirect that writes.
     */
    private function effectOf(Classification $classification, PartClassification $part): ShellEffect
    {
        if (! $part->isKnown()) {
            return ShellEffect::Unknown;
        }

        $facts = $classification->factsOf($part);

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

    private function hasExpansion(ShellNode $part): bool
    {
        return array_any($part->words, fn (Word $word) => $word->hasExpansion());
    }
}
