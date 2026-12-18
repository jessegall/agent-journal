<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;

/**
 * The nodes of some kinds in the files of the tree, each with its file, read in one walk of each file, so every reader
 * that needs them asks this index instead of walking the files again.
 */
final readonly class TreeNodeIndex
{
    /**
     * @param  array<class-string<Node>, list<array{TreeFile, Node}>>  $nodes  the nodes of each kind, with their files
     */
    private function __construct(
        private array $nodes,
    ) {}

    /**
     * The nodes of the kinds in every file of the tree, from one walk of each file.
     *
     * @param  CodebaseTree  $tree
     * @param  list<class-string<Node>>  $kinds
     * @return self
     */
    #[ReadsEveryFile('the index holds every node of its kinds')]
    public static function of(CodebaseTree $tree, array $kinds): self
    {
        $nodes = array_fill_keys($kinds, []);
        $kindsByClass = [];

        foreach ($tree->files() as $file) {
            self::collect($file, $file->statements, $kinds, $kindsByClass, $nodes);
        }

        return new self($nodes);
    }

    /**
     * Adds each node of the list and of every node below it to the kinds it is of; the kinds of each node class are
     * worked out once.
     *
     * @param  TreeFile  $file
     * @param  array<mixed>  $list
     * @param  list<class-string<Node>>  $kinds
     * @param  array<class-string<Node>, list<class-string<Node>>>  $kindsByClass
     * @param  array<class-string<Node>, list<array{TreeFile, Node}>>  $nodes
     */
    private static function collect(TreeFile $file, array $list, array $kinds, array &$kindsByClass, array &$nodes): void
    {
        foreach ($list as $node) {
            if (is_array($node)) {
                self::collect($file, $node, $kinds, $kindsByClass, $nodes);

                continue;
            }

            if (! $node instanceof Node) {
                continue;
            }

            $kindsByClass[$node::class] ??= array_values(array_filter($kinds, self::isOfKind($node, ?)));

            foreach ($kindsByClass[$node::class] as $kind) {
                $nodes[$kind][] = [
                    $file,
                    $node,
                ];
            }

            foreach ($node->getSubNodeNames() as $name) {
                $below = $node->$name;

                if ($below instanceof Node || is_array($below)) {
                    self::collect($file, is_array($below) ? $below : [$below], $kinds, $kindsByClass, $nodes);
                }
            }
        }
    }

    /**
     * Every node of the kind, with its file; the kind must be one the index was made with.
     *
     * @template T of Node
     *
     * @param  class-string<T>  $kind
     * @return list<array{TreeFile, T}>
     */
    public function nodesOf(string $kind): array
    {
        /** @var list<array{TreeFile, T}> $found */
        $found = $this->nodes[$kind];

        return $found;
    }

    /**
     * Whether the node is of the kind.
     *
     * @param  Node  $node
     * @param  class-string<Node>  $kind
     * @return bool
     */
    private static function isOfKind(Node $node, string $kind): bool
    {
        return $node instanceof $kind;
    }
}
