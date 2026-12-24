<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use PhpParser\Node;
use WeakMap;

/**
 * The searches an architecture rule makes in a parsed tree, answered as PhpParser's NodeFinder does from one walk: the
 * first search lays the tree out once in document order with each node's span, and each search for one type in one
 * subtree is kept, so the same question from any rule is answered once and no rule walks a tree itself.
 */
final class NodeIndex
{
    /**
     * The attribute holding where a node's subtree starts in its tree's list.
     */
    private const string START = 'nodeIndexStart';

    /**
     * The attribute holding where a node's subtree ends in its tree's list.
     */
    private const string END = 'nodeIndexEnd';

    /**
     * The attribute holding the top node of the tree the node was laid out in.
     */
    private const string TOP = 'nodeIndexTop';

    /**
     * Every node of a tree, in document order, by the tree's top node.
     *
     * @var WeakMap<Node, list<Node>>|null
     */
    private static WeakMap|null $layouts = null;

    /**
     * The nodes of each kind in a node's subtree, the node itself included, by the node and the kind.
     *
     * @var WeakMap<Node, array<class-string, list<Node>>>|null
     */
    private static WeakMap|null $types = null;

    /**
     * Forgets every layout, so trees a refactor step edited in place are laid out again when next searched.
     */
    public static function forgetLayouts(): void
    {
        self::$layouts = null;
        self::$types = null;
    }

    /**
     * Every node in the nodes' subtrees, the nodes themselves included, that is of the kind.
     *
     * @template TNode of Node
     *
     * @param  Node|array<array-key, mixed>  $nodes
     * @param  class-string<TNode>  $type
     * @return list<TNode>
     */
    public static function findInstanceOf(Node|array $nodes, string $type): array
    {
        $found = [];

        foreach (self::topsOf($nodes) as $node) {
            array_push($found, ...self::ofType($node, $type));
        }

        return $found;
    }

    /**
     * The first node in the nodes' subtrees, the nodes themselves included, that is of the kind.
     *
     * @template TNode of Node
     *
     * @param  Node|array<array-key, mixed>  $nodes
     * @param  class-string<TNode>  $type
     * @return TNode|null
     */
    public static function findFirstInstanceOf(Node|array $nodes, string $type): Node|null
    {
        foreach (self::topsOf($nodes) as $node) {
            $found = self::ofType($node, $type);

            if ($found !== []) {
                return $found[0];
            }
        }

        return null;
    }

    /**
     * Every node in the nodes' subtrees, the nodes themselves included, that the filter keeps.
     *
     * @param  Node|array<array-key, mixed>  $nodes
     * @param  callable(Node): bool  $filter
     * @return list<Node>
     */
    public static function find(Node|array $nodes, callable $filter): array
    {
        $found = [];

        foreach (self::topsOf($nodes) as $node) {
            foreach (self::subtreeOf($node) as $candidate) {
                if ($filter($candidate)) {
                    $found[] = $candidate;
                }
            }
        }

        return $found;
    }

    /**
     * The first node in the nodes' subtrees, the nodes themselves included, that the filter keeps.
     *
     * @param  Node|array<array-key, mixed>  $nodes
     * @param  callable(Node): bool  $filter
     * @return Node|null
     */
    public static function findFirst(Node|array $nodes, callable $filter): Node|null
    {
        foreach (self::topsOf($nodes) as $node) {
            foreach (self::subtreeOf($node) as $candidate) {
                if ($filter($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    /**
     * The nodes a search starts from: the one node, or every node of the list.
     *
     * @param  Node|array<array-key, mixed>  $nodes
     * @return list<Node>
     */
    private static function topsOf(Node|array $nodes): array
    {
        if ($nodes instanceof Node) {
            return [$nodes];
        }

        return array_values(array_filter($nodes, self::isNode(...)));
    }

    /**
     * @param  mixed  $value
     * @return bool
     */
    private static function isNode(mixed $value): bool
    {
        return $value instanceof Node;
    }

    /**
     * The nodes of the kind in the node's subtree, worked out once for the node and the kind.
     *
     * @template TNode of Node
     *
     * @param  Node  $node
     * @param  class-string<TNode>  $type
     * @return list<TNode>
     */
    private static function ofType(Node $node, string $type): array
    {
        self::$types ??= new WeakMap();

        $known = self::$types[$node] ?? [];

        if (! array_key_exists($type, $known)) {
            $subtree = self::subtreeOf($node);

            $known[$type] = array_values(array_filter($subtree, static fn (Node $found) => $found instanceof $type));

            self::$types[$node] = $known;
        }

        /**
         * @var list<TNode> $ofType
         */
        $ofType = $known[$type];

        return $ofType;
    }

    /**
     * The node and every node under it, in document order, read from its tree's one layout.
     *
     * @param  Node  $node
     * @return list<Node>
     */
    private static function subtreeOf(Node $node): array
    {
        if (! self::isLaidOut($node)) {
            self::layOut($node);
        }

        $top = $node->getAttribute(self::TOP);
        $layout = $top instanceof Node ? (self::$layouts[$top] ?? []) : [];
        $start = (int) $node->getAttribute(self::START);
        $end = (int) $node->getAttribute(self::END);

        return array_slice($layout, $start, $end - $start);
    }

    /**
     * Whether the node sits in a layout at the place its marks name: a copy of a node carries the marks of the tree
     * it was copied from, and is laid out again in its own tree.
     */
    private static function isLaidOut(Node $node): bool
    {
        $top = $node->getAttribute(self::TOP);
        $start = $node->getAttribute(self::START);
        $layout = $top instanceof Node ? (self::$layouts[$top] ?? []) : [];

        return is_int($start) && ($layout[$start] ?? null) === $node;
    }

    /**
     * Lays the node's whole subtree out once, each node marked with its span.
     */
    private static function layOut(Node $top): void
    {
        /**
         * @var WeakMap<Node, list<Node>> $layouts
         */
        $layouts = self::$layouts ?? new WeakMap();
        $layout = [];

        self::addToLayout($top, $top, $layout);

        $layouts[$top] = $layout;

        self::$layouts = $layouts;
    }

    /**
     * @param  Node  $node
     * @param  Node  $top
     * @param  list<Node>  $layout
     */
    private static function addToLayout(Node $node, Node $top, array &$layout): void
    {
        $start = count($layout);

        $layout[] = $node;

        foreach ($node->getSubNodeNames() as $name) {
            $child = $node->{$name};

            if ($child instanceof Node) {
                self::addToLayout($child, $top, $layout);
            }

            if (is_array($child)) {
                foreach ($child as $item) {
                    if ($item instanceof Node) {
                        self::addToLayout($item, $top, $layout);
                    }
                }
            }
        }

        $node->setAttribute(self::START, $start);
        $node->setAttribute(self::END, count($layout));
        $node->setAttribute(self::TOP, $top);
    }
}
