<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Syntax;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Http\Dtos\Redirect;
use App\Deprecated\Processes\Dtos\ShellTree;
use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\Exceptions\ShellGrammarStopped;
use App\Deprecated\Processes\Grammar\Dtos\SourceRange;
use App\Deprecated\Processes\Grammar\Dtos\TreeDiagnostic;
use App\Deprecated\Shell\Enums\AnalysisLimit;
use App\Deprecated\Shell\Enums\NodeType;
use App\Deprecated\Shell\Enums\ParseOutcome;
use App\Deprecated\Processes\Grammar\Syntax\TimeBudget;
use App\Deprecated\Processes\Grammar\Syntax\DraftNode;

/**
 * The tree of one analysis while it is built: every line read for it, the whole line and each substitution inside it,
 * adds its nodes here. It counts the executable segments, keeps the first unsupported construct and the time budget, and
 * becomes the finished ShellTree. A new draft is made for every analysis, so nothing of one line reaches the next.
 *
 * @deprecated
 */
final class TreeDraft
{
    /**
     * @var array<int, DraftNode>
     */
    private array $nodes = [];

    private int $nextId = 0;

    private int $executableSegments = 0;

    private AgentText|null $unsupportedReason = null;

    private int $unsupportedAt = 0;

    public function __construct(
        public readonly string $line,
        public readonly ShellDialect $dialect,
        private readonly TimeBudget $budget = new TimeBudget(),
    ) {}

    public function add(NodeType $type, SourceRange $range, int|null $parent = null): int
    {
        $id = $this->nextId++;
        $this->nodes[$id] = new DraftNode($type, $range, $parent ?? $id, $parent === null && $id === 0);

        if ($parent !== null) {
            $this->nodes[$parent]->children[] = $id;
        }

        return $id;
    }

    public function adopt(int $parent, int $child): void
    {
        $this->nodes[$child]->parent = $parent;
        $this->nodes[$parent]->children[] = $child;
    }

    /**
     * A new node that adopts the children in order and spans from the first child's start to the last child's end.
     *
     * @param  non-empty-list<int>  $children
     */
    public function addAround(NodeType $type, array $children): int
    {
        $lastChild = $children[array_key_last($children)];
        $end = $this->range($lastChild)->end;
        $node = $this->add($type, $this->rangeTo($children[0], $end));

        foreach ($children as $child) {
            $this->adopt($node, $child);
        }

        return $node;
    }

    public function remove(int $node): void
    {
        unset($this->nodes[$node]);
    }

    public function range(int $node): SourceRange
    {
        return $this->nodes[$node]->range;
    }

    public function hasChildren(int $node): bool
    {
        return $this->nodes[$node]->children !== [];
    }

    public function rangeTo(int $node, int $end): SourceRange
    {
        return new SourceRange($this->nodes[$node]->range->start, $end);
    }

    /**
     * @param  list<Word>  $words
     * @param  list<Redirect>  $redirects
     */
    public function finish(int $node, SourceRange $range, array $words, array $redirects): void
    {
        $this->nodes[$node]->range = $range;
        $this->nodes[$node]->words = $words;
        $this->nodes[$node]->redirects = $redirects;
    }

    /**
     * @param  list<Word>  $words
     */
    public function setWords(int $node, array $words): void
    {
        $this->nodes[$node]->words = $words;
    }

    /**
     * Turns a simple command the grammar does not support, such as set or shopt, into an Unsupported node that stays
     * in the tree and does not count as an executable segment.
     */
    public function markStatementUnsupported(int $node, AgentText $reason): void
    {
        $this->nodes[$node]->type = NodeType::Unsupported;
        $this->executableSegments--;
        $this->markUnsupported($reason, $this->nodes[$node]->range->start);
    }

    /**
     * @throws ShellGrammarStopped
     */
    public function countExecutableSegment(int $position): void
    {
        if (AnalysisLimit::ExecutableSegments->isPassedBy(++$this->executableSegments)) {
            throw ShellGrammarStopped::pastLimit(AnalysisLimit::ExecutableSegments, $position);
        }
    }

    public function undoExecutableSegmentCount(): void
    {
        $this->executableSegments--;
    }

    /**
     * Names the tree's outcome Unsupported by the first construct the grammar does not support.
     */
    public function markUnsupported(AgentText $reason, int $position): void
    {
        if ($this->unsupportedReason === null) {
            $this->unsupportedReason = $reason;
            $this->unsupportedAt = $position;
        }
    }

    /**
     * @throws ShellGrammarStopped
     */
    public function assertWithinBudget(int $position): void
    {
        if ($this->budget->isSpent()) {
            throw ShellGrammarStopped::pastLimit(AnalysisLimit::Milliseconds, $position);
        }
    }

    public function tree(int $root): ShellTree
    {
        $nodes = [];

        foreach ($this->nodes as $id => $node) {
            $nodes[$id] = $node->finished($id);
        }

        $outcome = $this->unsupportedReason === null ? ParseOutcome::Complete : ParseOutcome::Unsupported;

        $diagnostic = $this->diagnostic();

        return new ShellTree($this->line, $this->dialect, $outcome, $nodes, $root, $diagnostic);
    }

    private function diagnostic(): TreeDiagnostic|null
    {
        if ($this->unsupportedReason === null) {
            return null;
        }

        return TreeDiagnostic::at(
            $this->unsupportedAt,
            $this->unsupportedReason,
        );
    }
}
