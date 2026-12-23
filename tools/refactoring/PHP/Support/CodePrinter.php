<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Override;
use PhpParser\Comment;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Support\SectionDividerSyntax;

/**
 * Prints the changed parts of a file, and keeps the blank line under a section divider when the comment below it changed.
 */
final class CodePrinter extends Standard
{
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
