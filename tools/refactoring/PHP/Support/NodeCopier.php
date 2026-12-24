<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Override;
use PhpParser\Comment;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;

/**
 * Copies nodes for another file: without their places in the old one, with their comments, and with every class name
 * written whole, so the copy reads the same wherever it is put.
 */
final class NodeCopier extends NodeVisitorAbstract
{
    /**
     * A copy of the node for another file.
     *
     * @template T of Node
     *
     * @param  T  $node
     * @return T
     */
    public static function copyOf(Node $node): Node
    {
        $traverser = new NodeTraverser(new self());

        /**
         * @var array{T} $copies enterNode gives back a node of the same class, a name as a fully qualified name
         */
        $copies = $traverser->traverse([$node]);

        return $copies[0];
    }

    /**
     * The node copied without its places, a class name written whole.
     */
    #[Override]
    public function enterNode(Node $node): Node
    {
        $parent = $node->getAttribute('parent');

        $isClassName = $node instanceof Name
            && ! $node->isSpecialClassName()
            && ! $parent instanceof FuncCall
            && ! $parent instanceof ConstFetch;

        if ($isClassName) {
            return new FullyQualified(CodebaseTree::resolvedNameOf($node));
        }

        $comments = array_map(self::commentCopyOf(...), $node->getComments());
        $copy = clone $node;

        $copy->setAttributes($comments === [] ? [] : ['comments' => $comments]);

        return $copy;
    }

    /**
     * The comment without its place in the file.
     */
    private static function commentCopyOf(Comment $comment): Comment
    {
        if ($comment instanceof Doc) {
            return new Doc($comment->getText());
        }

        return new Comment($comment->getText());
    }
}
