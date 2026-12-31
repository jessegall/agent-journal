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
     * @var WeakMap<Node, array<string, list<Node>>>|null
     */
    private static WeakMap|null $types = null;

    /**
     * The places in a tree's list of the nodes of each class, by the tree's top node.
     *
     * @var WeakMap<Node, array<class-string, list<int>>>|null
     */
    private static WeakMap|null $positions = null;

    /**
     * How many nodes the searches of this process gave a rule or had it judge.
     */
    private static int $handed = 0;

    /**
     * How many nodes the searches of this process gave a rule or had it judge so far: the work a rule does itself.
     */
    public static function handed(): int
    {
        return self::$handed;
    }

    /**
     * Does work that every rule reading a file profits from, so it counts for none of them.
     *
     * @template TResult
     *
     * @param  \Closure(): TResult  $work
     * @return TResult
     */
    public static function uncounted(\Closure $work): mixed
    {
        $handed = self::$handed;

        try {
            return $work();
        } finally {
            self::$handed = $handed;
        }
    }

    /**
     * Forgets every layout, so trees a refactor step edited in place are laid out again when next searched.
     */
    public static function forgetLayouts(): void
    {
        self::$layouts = null;
        self::$types = null;
        self::$positions = null;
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
            array_push($found, ...self::ofTypes($node, [$type]));
        }

        self::$handed += count($found);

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
            $found = self::ofTypes($node, [$type]);

            if ($found !== []) {
                self::$handed++;

                return $found[0];
            }
        }

        return null;
    }

    /**
     * Every node of one of the kinds that the filter keeps, in document order: what a rule asks in place of judging
     * every node of a tree when it names the kinds it can keep.
     *
     * @param  Node|array<array-key, mixed>  $nodes
     * @param  non-empty-list<class-string<Node>>  $types
     * @param  callable(Node): bool  $filter
     * @return list<Node>
     */
    public static function findOfTypes(Node|array $nodes, array $types, callable $filter): array
    {
        $found = [];

        foreach (self::topsOf($nodes) as $node) {
            foreach (self::ofTypes($node, $types) as $candidate) {
                self::$handed++;

                if ($filter($candidate)) {
                    $found[] = $candidate;
                }
            }
        }

        return $found;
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
                self::$handed++;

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
                self::$handed++;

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
     * The nodes of one of the kinds in the node's subtree, in document order, worked out once for the node and the
     * kinds. A tree's top node picks them from its nodes grouped by class, so a search costs what it finds and not the
     * size of the tree.
     *
     * @param  Node  $node
     * @param  non-empty-list<class-string>  $types
     * @return list<Node>
     */
    private static function ofTypes(Node $node, array $types): array
    {
        self::$types ??= new WeakMap();

        $known = self::$types[$node] ?? [];
        $typeList = implode(',', $types);

        if (! array_key_exists($typeList, $known)) {
            $known[$typeList] = self::collectOfTypes($node, $types);

            self::$types[$node] = $known;
        }

        return $known[$typeList];
    }

    /**
     * @param  Node  $node
     * @param  non-empty-list<class-string>  $types
     * @return list<Node>
     */
    private static function collectOfTypes(Node $node, array $types): array
    {
        if (! self::isLaidOut($node)) {
            self::layOut($node);
        }

        if ($node->getAttribute(self::TOP) !== $node) {
            return array_values(array_filter(self::subtreeOf($node), static fn (Node $found) => self::isOf($found, $types)));
        }

        $positions = [];

        foreach (self::positionsByClass($node) as $class => $ofClass) {
            if (array_any($types, static fn (string $type): bool => ParsedFile::matchesType($class, $type))) {
                $positions[] = $ofClass;
            }
        }

        $merged = array_merge([], ...$positions);

        // The places of one class are in document order already.
        if (count($positions) > 1) {
            sort($merged);
        }

        $layout = self::$layouts[$node] ?? [];

        return array_map(static fn (int $position): Node => $layout[$position], $merged);
    }

    /**
     * @param  list<class-string>  $types
     */
    private static function isOf(Node $node, array $types): bool
    {
        return array_any($types, static fn (string $type): bool => ParsedFile::matchesType($node::class, $type));
    }

    /**
     * @param  Node  $top
     * @return array<class-string, list<int>>
     */
    private static function positionsByClass(Node $top): array
    {
        self::$positions ??= new WeakMap();

        if (isset(self::$positions[$top])) {
            return self::$positions[$top];
        }

        $byClass = [];

        foreach (self::$layouts[$top] ?? [] as $position => $node) {
            $byClass[$node::class][] = $position;
        }

        return self::$positions[$top] = $byClass;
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
        $started = microtime(true);

        self::addToLayout($top, $top, $layout);

        $layouts[$top] = $layout;

        self::$layouts = $layouts;

        if (self::$positions !== null) {
            unset(self::$positions[$top]);
        }

        WalkTimer::shared('node index', $started);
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
