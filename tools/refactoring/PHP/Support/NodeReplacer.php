<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;

/**
 * Puts a new node in the place of an old one in the old one's parent.
 */
final readonly class NodeReplacer
{
    /**
     * Puts the new node wherever the old one stood in its parent, gives it that parent and returns the parent.
     */
    public static function replace(Node $old, Node $new): Node
    {
        $parent = $old->getAttribute('parent');

        foreach ($parent->getSubNodeNames() as $property) {
            if ($old === $parent->$property) {
                $parent->$property = $new;
            }

            if (is_array($parent->$property)) {
                foreach ($parent->$property as $key => $child) {
                    if ($child === $old) {
                        $parent->$property[$key] = $new;
                    }
                }
            }
        }

        $new->setAttribute('parent', $parent);

        return $parent;
    }

    /**
     * Gives every node below the node its parent, so a node moved into a new one knows where it now stands.
     */
    public static function linkChildren(Node $node): void
    {
        foreach ($node->getSubNodeNames() as $name) {
            $children = is_array($node->$name) ? $node->$name : [$node->$name];

            foreach ($children as $child) {
                if ($child instanceof Node) {
                    $child->setAttribute('parent', $node);

                    self::linkChildren($child);
                }
            }
        }
    }
}
