<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Grammar\Nodes;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Parsing\Dtos\CommandSegment;
use App\Engine\Shell\Parsing\Dtos\Redirect;
use App\Engine\Shell\Parsing\Enums\Join;

/**
 * Nodes in a row with the join after each; the last one's join is End when it takes the join from outside.
 */
final class NodeSequence extends JournalDto
{
    /**
     * @param  list<Node>  $nodes
     * @param  list<Join>  $joins
     */
    public function __construct(
        public readonly array $nodes,
        public readonly array $joins,
    ) {}

    /**
     * The segments of every node in order, each node's last one joined to the next node.
     *
     * @param  Join  $after
     * @return list<CommandSegment>
     */
    public function segments(Join $after): array
    {
        $segments = [];

        foreach ($this->nodes as $index => $node) {
            $join = $this->joinAfter($index, $after);

            array_push($segments, ...$node->segments($join));
        }

        return $segments;
    }

    /**
     * This sequence with a trailing ; or newline on its last node dropped, so it takes the join from outside; a
     * trailing & keeps the last node in the background.
     */
    public function withLastJoinFromOutside(): self
    {
        $joins = $this->joins;
        $lastJoin = array_last($joins);

        if (Join::Sequence->is($lastJoin)) {
            $joins[array_key_last($joins)] = Join::End;
        }

        return new self($this->nodes, $joins);
    }

    /**
     * Whether the sequence holds one node only.
     */
    public function hasOneNode(): bool
    {
        return count($this->nodes) === 1;
    }

    /**
     * The first node of the sequence.
     */
    public function first(): Node
    {
        return $this->nodes[0];
    }

    /**
     * The redirects of the subshells and groups under every node.
     *
     * @return list<Redirect>
     */
    public function compoundRedirects(): array
    {
        $redirects = [];

        foreach ($this->nodes as $node) {
            array_push($redirects, ...$node->compoundRedirects());
        }

        return $redirects;
    }

    /**
     * Whether every node could be read.
     */
    public function isSupported(): bool
    {
        return array_all($this->nodes, self::isSupportedNode(...));
    }

    /**
     * The join after the node at the index: its own, or the join from outside for a last node that has none.
     */
    private function joinAfter(int $index, Join $after): Join
    {
        $join = $this->joins[$index];

        if ($join->is(Join::End)) {
            return $after;
        }

        return $join;
    }

    /**
     * Whether the node could be read.
     */
    private static function isSupportedNode(Node $node): bool
    {
        return $node->isSupported();
    }
}
