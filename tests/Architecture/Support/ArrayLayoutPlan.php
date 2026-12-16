<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\Return_;
use PhpToken;
use Tests\Support\ScanCache\NodeIndex;

/**
 * How a file's arrays are laid out: a returned or yielded array opens one entry a line at every level, any other
 * array of two or more entries that share a line goes one to a line, and an argument that fits its line once joined
 * stands on one line. Arrays holding comments or multi-line strings, array() and destructuring stay as written.
 *
 * @phpstan-type ArrayEdit array{start: int, end: int, text: string, line: int}
 */
final class ArrayLayoutPlan
{
    /**
     * The line width.
     */
    private const int LINE_WIDTH = 120;

    /**
     * The edits that lay out the file's outermost arrays to be laid out, nested ones written inside them.
     *
     * @param  string  $code
     * @param  array<Node>  $statements
     * @return list<ArrayEdit>
     */
    public static function editsFor(string $code, array $statements): array
    {
        $arrays = [];

        foreach (NodeIndex::findInstanceOf($statements, Array_::class) as $array) {
            if (self::canMove($code, $array)) {
                $arrays[] = $array;
            }
        }

        $actions = [];

        foreach ($arrays as $array) {
            $action = self::actionOf($code, $array, $actions);

            if ($action !== null) {
                $actions[spl_object_id($array)] = $action;
            }
        }

        $edits = [];

        foreach (self::outermost($arrays, $actions) as $array) {
            $indent = self::indentAt($code, $array->getStartFilePos());
            $text = self::written($code, $array, $actions, $indent);
            $start = $array->getStartFilePos();
            $end = $array->getEndFilePos() + 1;

            if ($text !== substr($code, $start, $end - $start)) {
                $edits[] = [
                    'start' => $start,
                    'end' => $end,
                    'text' => $text,
                    'line' => $array->getStartLine(),
                ];
            }
        }

        return $edits;
    }

    /**
     * What the array needs: to be joined onto one line, split one entry a line, or nothing.
     *
     * @param  string  $code
     * @param  Array_  $array
     * @param  array<int, string>  $actions  what the arrays around it need
     * @return string|null
     */
    private static function actionOf(string $code, Array_ $array, array $actions): string|null
    {
        $hasItems = $array->items !== [];

        if ($hasItems && self::standsInOpenList($code, $array, $actions)) {
            if (self::standsOnePerLine($array)) {
                return null;
            }

            return 'split';
        }

        if (self::isJoinable($code, $array)) {
            return 'join';
        }

        if (self::isReturned($array) && $hasItems && ! self::standsOnePerLine($array)) {
            return 'split';
        }

        $isCramped = self::sharesLines($array) && ! self::isDestructuring($array) && ! self::fitsAsArgument($code, $array);

        if ($isCramped) {
            return 'split';
        }

        return null;
    }

    /**
     * The arrays with an action that no other array with an action holds.
     *
     * @param  list<Array_>  $arrays
     * @param  array<int, string>  $actions
     * @return list<Array_>
     */
    private static function outermost(array $arrays, array $actions): array
    {
        $acting = [];

        foreach ($arrays as $array) {
            if (isset($actions[spl_object_id($array)])) {
                $acting[] = $array;
            }
        }

        $outermost = [];

        foreach ($acting as $inner) {
            if (! self::isInsideAny($inner, $acting)) {
                $outermost[] = $inner;
            }
        }

        return $outermost;
    }

    /**
     * Whether another of the arrays holds the array.
     *
     * @param  Array_  $inner
     * @param  list<Array_>  $arrays
     * @return bool
     */
    private static function isInsideAny(Array_ $inner, array $arrays): bool
    {
        foreach ($arrays as $outer) {
            $holds = $outer !== $inner && $outer->getStartFilePos() <= $inner->getStartFilePos()
                && $outer->getEndFilePos() >= $inner->getEndFilePos();

            if ($holds) {
                return true;
            }
        }

        return false;
    }

    /**
     * The array as its action writes it, for a line indented the given way; an array with no action keeps its text with
     * the arrays inside it written anew.
     *
     * @param  string  $code
     * @param  Array_  $array
     * @param  array<int, string>  $actions
     * @param  string  $indent
     * @return string
     */
    private static function written(string $code, Array_ $array, array $actions, string $indent): string
    {
        $items = array_values($array->items);
        $action = $actions[spl_object_id($array)] ?? null;

        if ($action === 'join') {
            $entries = [];

            foreach ($items as $item) {
                $entries[] = self::textOf($code, $item);
            }

            return '['.implode(', ', $entries).']';
        }

        if ($action !== 'split') {
            return self::withInnerWritten($code, $array, $actions, 0);
        }

        $text = "[\n";

        foreach ($items as $item) {
            $shift = strlen($indent) + 4 - strlen(self::indentAt($code, $item->getStartFilePos()));
            $text .= $indent.'    '.self::withInnerWritten($code, $item, $actions, $shift).",\n";
        }

        return $text.$indent.']';
    }

    /**
     * The node's text moved by the shift, each array inside it with an action written anew at its new indentation.
     *
     * @param  string  $code
     * @param  Node  $node
     * @param  array<int, string>  $actions
     * @param  int  $shift
     * @return string
     */
    private static function withInnerWritten(string $code, Node $node, array $actions, int $shift): string
    {
        $inside = [];

        foreach (NodeIndex::findInstanceOf($node, Array_::class) as $array) {
            if ($array !== $node) {
                $inside[] = $array;
            }
        }

        $inner = self::outermost($inside, $actions);

        usort($inner, static fn (Array_ $first, Array_ $second): int => $first->getStartFilePos() <=> $second->getStartFilePos());

        $cursor = $node->getStartFilePos();
        $text = '';

        foreach ($inner as $array) {
            $before = substr($code, $cursor, $array->getStartFilePos() - $cursor);
            $newIndent = self::shiftedIndent(self::indentAt($code, $array->getStartFilePos()), $shift);
            $text .= self::shifted($before, $shift).self::written($code, $array, $actions, $newIndent);
            $cursor = $array->getEndFilePos() + 1;
        }

        $rest = substr($code, $cursor, $node->getEndFilePos() + 1 - $cursor);

        return $text.self::shifted($rest, $shift);
    }

    /**
     * The text with each of its later lines moved right by the shift, or left when it is negative.
     */
    private static function shifted(string $text, int $shift): string
    {
        if ($shift >= 0) {
            return str_replace("\n", "\n".str_repeat(' ', $shift), $text);
        }

        return (string) preg_replace('/\n {0,'.(-$shift).'}/', "\n", $text);
    }

    /**
     * The indentation moved by the shift.
     */
    private static function shiftedIndent(string $indent, int $shift): string
    {
        return str_repeat(' ', max(0, strlen($indent) + $shift));
    }

    /**
     * Whether the array can be laid out from its entries' text alone: short syntax, no comment and no multi-line string
     * inside it.
     */
    private static function canMove(string $code, Array_ $array): bool
    {
        if ($array->getAttribute('kind') !== Array_::KIND_SHORT) {
            return false;
        }

        foreach (PhpToken::tokenize('<?php '.self::textOf($code, $array)) as $token) {
            $isComment = $token->is([T_COMMENT, T_DOC_COMMENT, T_START_HEREDOC]);
            $isString = $token->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE]);

            if ($isComment || ($isString && str_contains($token->text, "\n"))) {
                return false;
            }
        }

        return true;
    }

    /**
     * The array the node stands in, through the arrays and entries that hold it; the node itself when none does.
     */
    private static function outermostArrayOf(Node $node): Node
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof ArrayItem || $parent instanceof Array_) {
            $node = $parent;
            $parent = $node->getAttribute('parent');
        }

        return $node;
    }

    /**
     * Whether the array is the value of an argument or an entry that starts a line of its own, or will, so the list it stands in is
     * open.
     *
     * @param  string  $code
     * @param  Array_  $array
     * @param  array<int, string>  $actions
     * @return bool
     */
    private static function standsInOpenList(string $code, Array_ $array, array $actions): bool
    {
        $holder = $array->getAttribute('parent');
        $isValue = $holder instanceof Arg || ($holder instanceof ArrayItem && $holder->value === $array);

        if (! $isValue || self::isDestructuring($array)) {
            return false;
        }

        $list = $holder->getAttribute('parent');

        if ($list instanceof Array_ && ($actions[spl_object_id($list)] ?? null) === 'split') {
            return true;
        }

        $start = $holder->getStartFilePos();
        $lineStart = self::lineStartOf($code, $start);

        return trim(substr($code, $lineStart, $start - $lineStart)) === '';
    }

    /**
     * Whether the array stands in a returned or yielded array, at any level.
     */
    private static function isReturned(Array_ $array): bool
    {
        $holder = self::outermostArrayOf($array)->getAttribute('parent');

        return $holder instanceof Return_ || $holder instanceof Yield_;
    }

    /**
     * Whether the array is the left side of a destructuring, whose entries are names to fill.
     */
    private static function isDestructuring(Array_ $array): bool
    {
        $outermost = self::outermostArrayOf($array);
        $holder = $outermost->getAttribute('parent');

        if ($holder instanceof Assign || $holder instanceof AssignRef) {
            return $holder->var === $outermost;
        }

        return $holder instanceof Foreach_ && ($holder->valueVar === $outermost || $holder->keyVar === $outermost);
    }

    /**
     * Whether the array stands in a call's argument.
     */
    private static function isArgument(Array_ $array): bool
    {
        return self::outermostArrayOf($array)->getAttribute('parent') instanceof Arg;
    }

    /**
     * Whether each entry stands on a line of its own, the first below the opening bracket and the closing bracket on a
     * line of its own.
     */
    private static function standsOnePerLine(Array_ $array): bool
    {
        $items = array_values($array->items);
        $lines = [];

        foreach ($items as $item) {
            $lines[] = $item->getStartLine();
        }

        $lastItem = $items[count($items) - 1] ?? null;
        $isOnSeparateLines = count(array_unique($lines)) === count($lines) && ($lines[0] ?? 0) !== $array->getStartLine();

        return $isOnSeparateLines && $lastItem !== null && $lastItem->getEndLine() !== $array->getEndLine();
    }

    /**
     * Whether two entries share a line, or the first sits on the line of the opening bracket.
     */
    private static function sharesLines(Array_ $array): bool
    {
        $items = array_values($array->items);

        if (count($items) < 2) {
            return false;
        }

        $lines = [];

        foreach ($items as $item) {
            $lines[] = $item->getStartLine();
        }

        return count(array_unique($lines)) < count($lines) || $lines[0] === $array->getStartLine();
    }

    /**
     * Whether the array is an argument that fits its line once joined: each entry on one line, the line 120 wide.
     */
    private static function fitsAsArgument(string $code, Array_ $array): bool
    {
        if (! self::isArgument($array) || self::isReturned($array)) {
            return false;
        }

        foreach ($array->items as $item) {
            if ($item->getStartLine() !== $item->getEndLine()) {
                return false;
            }
        }

        return mb_strlen(self::joinedLine($code, $array)) <= self::LINE_WIDTH;
    }

    /**
     * Whether the array is an argument split over lines that one line would hold, with no other split array on its
     * first or last line.
     */
    private static function isJoinable(string $code, Array_ $array): bool
    {
        if ($array->getStartLine() === $array->getEndLine() || ! self::fitsAsArgument($code, $array)) {
            return false;
        }

        $lineStart = self::lineStartOf($code, $array->getStartFilePos());
        $before = substr($code, $lineStart, $array->getStartFilePos() - $lineStart);
        $afterEnd = self::lineEndOf($code, $array->getEndFilePos());
        $after = substr($code, $array->getEndFilePos() + 1, $afterEnd - $array->getEndFilePos() - 1);
        $closesBefore = substr_count($before, ']') > substr_count($before, '[');

        return ! $closesBefore && substr_count($after, '[') <= substr_count($after, ']');
    }

    /**
     * The line the array stands on, written with all its entries on that one line.
     */
    private static function joinedLine(string $code, Array_ $array): string
    {
        $lineStart = self::lineStartOf($code, $array->getStartFilePos());
        $lineEnd = self::lineEndOf($code, $array->getEndFilePos());
        $entries = [];

        foreach ($array->items as $item) {
            $entries[] = self::textOf($code, $item);
        }

        $before = substr($code, $lineStart, $array->getStartFilePos() - $lineStart);
        $after = substr($code, $array->getEndFilePos() + 1, $lineEnd - $array->getEndFilePos() - 1);

        return $before.'['.implode(', ', $entries).']'.$after;
    }

    /**
     * The node's text as the code holds it.
     */
    private static function textOf(string $code, Node $node): string
    {
        return substr($code, $node->getStartFilePos(), $node->getEndFilePos() + 1 - $node->getStartFilePos());
    }

    /**
     * The white space that opens the line holding the position.
     */
    private static function indentAt(string $code, int $position): string
    {
        $from = self::lineStartOf($code, $position);

        return substr($code, $from, strspn($code, " \t", $from));
    }

    /**
     * Where the line holding the position starts.
     */
    private static function lineStartOf(string $code, int $position): int
    {
        $newline = strrpos(substr($code, 0, $position), "\n");

        if ($newline === false) {
            return 0;
        }

        return $newline + 1;
    }

    /**
     * Where the line holding the position ends.
     */
    private static function lineEndOf(string $code, int $position): int
    {
        $newline = strpos($code, "\n", $position);

        if ($newline === false) {
            return strlen($code);
        }

        return $newline;
    }
}
