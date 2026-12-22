<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Stmt\Foreach_;
use PhpToken;
use Tests\Support\ScanCache\NodeIndex;

/**
 * How a file's arrays are laid out: an array with keys and two or more entries opens one entry a line, any other stands
 * on one line when that line fits. Arrays holding comments or multi-line strings, array() and destructuring stay as
 * written.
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
     * The end of a line that only closes what the array stands in.
     */
    private const string LINE_END = '/^[)\]},;]*( as .*| ?=> \[| \{)?$/';

    /**
     * How far an entry stands in from the array that holds it.
     */
    private const string INDENT = '    ';

    /**
     * Whether an array can be laid out, by the array's object id.
     *
     * @var array<int, bool>
     */
    private array $movable = [];

    /**
     * @param  string  $code  the text of the file
     */
    private function __construct(private readonly string $code) {}

    /**
     * The edits that lay out the file's outermost arrays, the ones inside them written anew with them.
     *
     * @param  string  $code
     * @param  array<Node>  $statements
     * @return list<ArrayEdit>
     */
    public static function editsFor(string $code, array $statements): array
    {
        $plan = new self($code);
        $arrays = $plan->outermostIn($statements);
        $written = '';
        $cursor = 0;
        $edits = [];

        foreach ($arrays as $position => $array) {
            $start = $array->getStartFilePos();
            $next = $arrays[$position + 1] ?? null;
            $written = self::lastLineOf($written.substr($code, $cursor, $start - $cursor));
            $text = $plan->layOut($array, $written, $plan->restOfLine($array, $next, strlen($code)));
            $written .= $text;
            $cursor = $array->getEndFilePos() + 1;

            if ($text !== $plan->textOf($array)) {
                $edits[] = [
                    'start' => $start,
                    'end' => $cursor,
                    'text' => $text,
                    'line' => $array->getStartLine(),
                ];
            }
        }

        return $edits;
    }

    /**
     * The array as it stands between the text before and after it on its line: on that line when it fits and nothing in
     * it opens, else one entry a line. One that is too long but has more of the call behind it keeps its layout, as the
     * call is what has to open.
     */
    private function layOut(Array_ $array, string $before, string $after): string
    {
        $joined = $this->joined($array);
        $fits = $joined !== null && mb_strlen($before.$joined.$after) <= self::LINE_WIDTH;

        if ($joined !== null && ($fits || $array->items === [])) {
            return $joined;
        }

        $holdsOneLongEntry = count($array->items) === 1 && $joined === null;
        $isFollowedByMore = $joined !== null && preg_match(self::LINE_END, $after) !== 1;

        if ($holdsOneLongEntry || $isFollowedByMore) {
            return $this->moved($array, $before, $after, 0);
        }

        return $this->opened($array, self::indentOf($before));
    }

    /**
     * The array on one line; null when it has keys and two or more entries, or an entry stands over lines of its own.
     */
    private function joined(Array_ $array): string|null
    {
        $entries = [];

        foreach ($array->items as $item) {
            $entries[] = $this->joinedEntry($item);
        }

        $opens = count($entries) > 1 && array_any($array->items, static fn (ArrayItem $item): bool => $item->key !== null);

        if ($opens || in_array(null, $entries, true)) {
            return null;
        }

        return '['.implode(', ', $entries).']';
    }

    /**
     * The entry on one line, with the arrays inside it joined; null when it needs more lines.
     */
    private function joinedEntry(ArrayItem $item): string|null
    {
        $text = '';
        $cursor = $item->getStartFilePos();

        foreach ($this->outermostIn([$item]) as $array) {
            $joined = $this->joined($array);

            if ($joined === null) {
                return null;
            }

            $text .= substr($this->code, $cursor, $array->getStartFilePos() - $cursor).$joined;
            $cursor = $array->getEndFilePos() + 1;
        }

        $text .= substr($this->code, $cursor, $item->getEndFilePos() + 1 - $cursor);

        if (str_contains($text, "\n")) {
            return null;
        }

        return $text;
    }

    /**
     * The array with one entry a line, closed at the indentation.
     */
    private function opened(Array_ $array, string $indent): string
    {
        $lines = [];

        foreach ($array->items as $item) {
            $entryIndent = $indent.self::INDENT;
            $shift = strlen($entryIndent) - strlen($this->indentAt($item->getStartFilePos()));

            $lines[] = $entryIndent.$this->moved($item, $entryIndent, ',', $shift).",\n";
        }

        return "[\n".implode($lines).$indent.']';
    }

    /**
     * The node's text with its later lines moved by the shift, and each array inside it laid out anew.
     */
    private function moved(Node $node, string $before, string $after, int $shift): string
    {
        $arrays = $this->outermostIn(self::childrenOf($node));
        $written = $before;
        $cursor = $node->getStartFilePos();
        $end = $node->getEndFilePos() + 1;

        foreach ($arrays as $position => $array) {
            $next = $arrays[$position + 1] ?? null;
            $rest = $this->restOfLine($array, $next, $end);
            $endsNode = $next === null && ! str_contains(substr($this->code, $array->getEndFilePos(), $end - $array->getEndFilePos()), "\n");
            $written .= self::shifted(substr($this->code, $cursor, $array->getStartFilePos() - $cursor), $shift);
            $written .= $this->layOut($array, self::lastLineOf($written), $endsNode ? $rest.$after : $rest);
            $cursor = $array->getEndFilePos() + 1;
        }

        $written .= self::shifted(substr($this->code, $cursor, $end - $cursor), $shift);

        return substr($written, strlen($before));
    }

    /**
     * The text that follows the array on its last line, up to the bracket of the next array or the end.
     */
    private function restOfLine(Array_ $array, Array_|null $next, int $end): string
    {
        $from = $array->getEndFilePos() + 1;
        $until = $next === null ? $end : $next->getStartFilePos() + 1;

        return explode("\n", substr($this->code, $from, $until - $from))[0];
    }

    /**
     * The arrays to lay out in the nodes that no other such array holds, in the order they stand.
     *
     * @param  array<Node>  $nodes
     * @return list<Array_>
     */
    private function outermostIn(array $nodes): array
    {
        $arrays = array_filter(NodeIndex::findInstanceOf($nodes, Array_::class), $this->canMove(...));
        $outermost = [];
        $end = -1;

        usort(
            $arrays,
            static fn (Array_ $first, Array_ $second): int => $first->getStartFilePos() <=> $second->getStartFilePos(),
        );

        foreach ($arrays as $array) {
            if ($array->getStartFilePos() > $end) {
                $outermost[] = $array;

                $end = $array->getEndFilePos();
            }
        }

        return $outermost;
    }

    /**
     * Whether the array can be laid out from its entries' text alone: short syntax, no comment and no multi-line string
     * inside it, and no names to fill.
     */
    private function canMove(Array_ $array): bool
    {
        return $this->movable[spl_object_id($array)] ??= $array->getAttribute('kind') === Array_::KIND_SHORT
            && ! self::isDestructuring($array)
            && ! $this->holdsFixedText($array);
    }

    /**
     * Whether the array holds a comment or a string over several lines.
     */
    private function holdsFixedText(Array_ $array): bool
    {
        foreach (PhpToken::tokenize('<?php '.$this->textOf($array)) as $token) {
            $isComment = $token->is([T_COMMENT, T_DOC_COMMENT, T_START_HEREDOC]);
            $isString = $token->is([T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE]);

            if ($isComment || ($isString && str_contains($token->text, "\n"))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the array is the left side of a destructuring, whose entries are names to fill.
     */
    private static function isDestructuring(Array_ $array): bool
    {
        $outermost = $array;
        $holder = $array->getAttribute('parent');

        while ($holder instanceof ArrayItem || $holder instanceof Array_) {
            $outermost = $holder;
            $holder = $holder->getAttribute('parent');
        }

        if ($holder instanceof Assign || $holder instanceof AssignRef) {
            return $holder->var === $outermost;
        }

        return $holder instanceof Foreach_ && ($holder->valueVar === $outermost || $holder->keyVar === $outermost);
    }

    /**
     * The nodes to search for arrays inside the node: the entries of an array, else the node.
     *
     * @param  Node  $node
     * @return array<Node>
     */
    private static function childrenOf(Node $node): array
    {
        if ($node instanceof Array_) {
            return $node->items;
        }

        return [$node];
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
     * The node's text as the code holds it.
     */
    private function textOf(Node $node): string
    {
        return substr($this->code, $node->getStartFilePos(), $node->getEndFilePos() + 1 - $node->getStartFilePos());
    }

    /**
     * The white space that opens the line holding the position.
     */
    private function indentAt(int $position): string
    {
        return self::indentOf(self::lastLineOf(substr($this->code, 0, $position)));
    }

    /**
     * The white space that opens the line.
     */
    private static function indentOf(string $line): string
    {
        return substr($line, 0, strspn($line, " \t"));
    }

    /**
     * The text after its last line break.
     */
    private static function lastLineOf(string $text): string
    {
        $lines = explode("\n", $text);

        return $lines[count($lines) - 1];
    }
}
