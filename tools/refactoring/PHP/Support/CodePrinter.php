<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Override;
use PhpParser\Comment;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Support\SectionDividerSyntax;

/**
 * Prints the changed parts of a file, and keeps the blank line under a section divider when the comment below it changed.
 */
final class CodePrinter extends Standard
{
    /**
     * The mark on a constructor a writer made, which is printed with one promoted property a line.
     */
    public const string PROMOTING = 'promoting';

    /**
     * A marked constructor as the project lays one out: a comma behind the last parameter and the braces after it.
     */
    #[Override]
    protected function pStmt_ClassMethod(ClassMethod $node): string
    {
        if (! $node->hasAttribute(self::PROMOTING)) {
            return parent::pStmt_ClassMethod($node);
        }

        $parameters = $this->pCommaSeparatedMultiline($node->params, true);

        return $this->pModifiers($node->flags)."function {$node->name}({$parameters}{$this->nl}) {}";
    }

    /**
     * The comments above a node as text, with a blank line under each section divider among them.
     *
     * @param  array<Comment>  $comments
     */
    #[Override]
    protected function pComments(array $comments): string
    {
        $printed = [];

        foreach ($comments as $comment) {
            $isDivider = $comment !== array_last($comments) && SectionDividerSyntax::hasForm($comment->getText());
            $blankLine = $isDivider ? "\n" : '';

            $printed[] = parent::pComments([$comment]).$blankLine;
        }

        return implode($this->nl, $printed);
    }
}
