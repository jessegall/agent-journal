<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Comment;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Support\ScanCache\NodeIndex;

/**
 * The comments that divide a class into sections, and the form they must take: // ----------[ Name ]----------, its
 * name one word, two at most.
 */
final class SectionDividerSyntax
{
    /**
     * The one form of a section divider, with its name in its group.
     */
    private const string FORM = '/^\/\/ ----------\[ ([^\]]+) \]----------$/';

    /**
     * The most words a section's name holds.
     */
    private const int NAME_WORD_LIMIT = 2;

    /**
     * Every line comment between the members of a class: its line and its text.
     *
     * @param  list<Node>  $statements
     * @return array<int, string>
     */
    public static function dividersIn(array $statements): array
    {
        $dividers = [];

        foreach (NodeIndex::findInstanceOf($statements, ClassLike::class) as $class) {
            foreach ($class->stmts as $member) {
                $dividers += self::lineCommentsOf($member);
            }
        }

        ksort($dividers);

        return $dividers;
    }

    /**
     * The lines of the line comments between the members of the class itself.
     *
     * @param  ClassLike  $class
     * @return list<int>
     */
    public static function commentLinesOf(ClassLike $class): array
    {
        $lines = [];

        foreach ($class->stmts as $member) {
            array_push($lines, ...array_keys(self::lineCommentsOf($member)));
        }

        return $lines;
    }

    /**
     * Whether a divider is written in its one form.
     */
    public static function hasForm(string $divider): bool
    {
        return preg_match(self::FORM, $divider) === 1;
    }

    /**
     * Whether a divider in its form names its section in one word, or two.
     */
    public static function hasShortName(string $divider): bool
    {
        preg_match(self::FORM, $divider, $match);

        return count(preg_split('/\s+/', trim($match[1] ?? '')) ?: []) <= self::NAME_WORD_LIMIT;
    }

    /**
     * The section's name a divider of any form holds: its words without the marks around them.
     */
    public static function nameOf(string $divider): string
    {
        $words = trim((string) preg_replace('/[\/\-=\[\]#*]+/', ' ', $divider));

        return ucfirst((string) preg_replace('/\s+/', ' ', $words));
    }

    /**
     * The divider of a section, in its one form.
     */
    public static function dividerOf(string $name): string
    {
        return "// ----------[ {$name} ]----------";
    }

    /**
     * Whether a name is short enough for a section: one word, or two.
     */
    public static function isShortName(string $name): bool
    {
        return count(preg_split('/\s+/', trim($name)) ?: []) <= self::NAME_WORD_LIMIT;
    }

    /**
     * The line comments above the member, by line.
     *
     * @param  Node  $member
     * @return array<int, string>
     */
    private static function lineCommentsOf(Node $member): array
    {
        $comments = [];

        foreach (array_filter($member->getComments(), self::isLineComment(...)) as $comment) {
            $comments[$comment->getStartLine()] = trim($comment->getText());
        }

        return $comments;
    }

    /**
     * Whether a comment is a // line comment, not a doc comment or a block comment.
     */
    private static function isLineComment(Comment $comment): bool
    {
        return ! $comment instanceof Doc && str_starts_with(trim($comment->getText()), '//');
    }
}
