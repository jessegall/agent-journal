<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Access\Dtos\ShellNode;
use App\Deprecated\Http\Dtos\Redirect;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\Exceptions\ShellNodeMissing;
use App\Deprecated\Processes\Grammar\Dtos\SourceRange;
use App\Deprecated\Processes\Grammar\Dtos\TreeDiagnostic;
use App\Deprecated\Shell\Enums\ParseOutcome;
use Spatie\LaravelData\Dto;

/**
 * A shell line read as a tree: the unchanged source, its dialect and outcome, every node by id from the root, and
 * a diagnostic when the line was invalid, unsupported or past a limit.
 *
 * @deprecated
 */
final class ShellTree extends Dto
{
    /**
     * @param  array<int, ShellNode>  $nodes  by node id
     */
    public function __construct(
        public readonly string $source,
        public readonly ShellDialect $dialect,
        public readonly ParseOutcome $outcome,
        public readonly array $nodes,
        public readonly int $root,
        public readonly TreeDiagnostic|null $diagnostic = null,
    ) {}

    /**
     * The source text a range covers.
     */
    public function textOf(SourceRange $range): string
    {
        return substr($this->source, $range->start, max(0, $range->end - $range->start));
    }

    /**
     * A node's own source with its redirects taken out and its spaces collapsed, as the command to run instead.
     */
    public function withoutRedirects(ShellNode $node): string
    {
        $text = '';
        $at = $node->range->start;

        foreach ($node->redirects as $redirect) {
            $text .= $this->textOf(new SourceRange($at, $redirect->range->start));
            $at = $redirect->range->end;
        }

        $text .= $this->textOf(new SourceRange($at, $node->range->end));

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    /**
     * @throws ShellNodeMissing
     */
    public function node(int $id): ShellNode
    {
        return $this->nodes[$id] ?? throw ShellNodeMissing::withId($id);
    }

    /**
     * @return list<ShellNode>
     */
    public function children(int $id): array
    {
        return array_map($this->node(...), $this->node($id)->children);
    }

    /**
     * The simple commands of the line in the order they are shown, depth first from the root, nested substitutions
     * and wrapped commands included.
     *
     * @return list<ShellNode>
     */
    public function executableSegments(): array
    {
        $segments = [];
        $pending = [$this->root];

        while ($pending !== []) {
            $node = $this->node(array_shift($pending));

            if ($node->type->isExecutable()) {
                $segments[] = $node;
            }

            array_unshift($pending, ...$node->children);
        }

        return $segments;
    }

    /**
     * Every redirect of the line, in source order.
     *
     * @return list<Redirect>
     */
    public function redirects(): array
    {
        $nodes = array_values($this->nodes);
        $redirectLists = array_map(fn (ShellNode $node) => $node->redirects, $nodes);
        $redirects = array_merge(...$redirectLists);

        usort($redirects, fn (Redirect $first, Redirect $second) => $first->range->start <=> $second->range->start);

        return $redirects;
    }
}
