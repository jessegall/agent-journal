<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Return_;
use PhpToken;
use Tests\Support\ScanCache\NodeIndex;

/**
 * How a returned or yielded call stands: on one line when the whole statement fits and no call of it takes more than
 * five arguments, else with the arguments one per line. A statement with an array, a closure, a match, a comment or a
 * call chain over several lines keeps its layout.
 */
final class ReturnedCallLayout
{
    /**
     * The line limit.
     */
    private const int LINE_LIMIT = 120;

    /**
     * The argument limit.
     */
    private const int ARGUMENT_LIMIT = 5;

    /**
     * The tokens a joined line never puts beside a removed line break: a chain or an operator that starts or ends a line.
     */
    private const array BREAKING_TOKENS = [
        '->',
        '?->',
        '::',
        '.',
        '?',
        ':',
        '&&',
        '||',
        '??',
    ];

    /**
     * Each returned or yielded call that stands another way, with its line, its position in the code and its right text.
     *
     * @param  string  $code
     * @param  list<Node>  $statements
     * @return list<array{line: int, start: int, end: int, text: string}>
     */
    public static function changesIn(string $code, array $statements): array
    {
        $changes = [];

        foreach (NodeIndex::find($statements, self::handsBackACall(...)) as $statement) {
            $start = $statement->getStartFilePos();
            $end = $statement->getEndFilePos() + 1;
            $written = substr($code, $start, $end - $start);
            $indent = self::indentAt($code, $start);
            $right = self::joined($statement, $written, $indent) ?? self::wrapped($statement, $code, $start, $end, $indent);

            if ($right !== null && $right !== $written) {
                $changes[] = [
                    'line' => $statement->getStartLine(),
                    'start' => $start,
                    'end' => $end,
                    'text' => $right,
                ];
            }
        }

        return $changes;
    }

    /**
     * Whether the statement returns or yields a call.
     */
    private static function handsBackACall(Node $node): bool
    {
        return self::callOf($node) !== null;
    }

    /**
     * The call the statement returns or yields, also one whose answer it keeps; null for any other statement.
     */
    private static function callOf(Node $node): CallLike|null
    {
        $value = match (true) {
            $node instanceof Return_ => $node->expr,
            $node instanceof Expression && $node->expr instanceof Expr\Assign => $node->expr->expr,
            $node instanceof Expression => $node->expr,
            default => null,
        };

        $isYield = $value instanceof Yield_;
        $call = $isYield ? $value->value : $value;
        $isHandedBack = $isYield || $node instanceof Return_;

        if (! $isHandedBack || ! $call instanceof CallLike || $call->isPartialFunctionApplication()) {
            return null;
        }

        return $call;
    }

    /**
     * The statement on one line; null when it does not fit there or keeps its layout.
     */
    private static function joined(Node $statement, string $written, string $indent): string|null
    {
        if (self::keepsItsLayout($statement) || self::takesManyArguments($statement)) {
            return null;
        }

        $text = self::withoutLineBreaks($written);

        if ($text === null || strlen($indent.$text) > self::LINE_LIMIT) {
            return null;
        }

        return $text;
    }

    /**
     * Whether the statement holds something that stands over several lines by itself.
     */
    private static function keepsItsLayout(Node $statement): bool
    {
        $holdsLayout = static fn (Node $node): bool => $node instanceof Expr\Closure || $node instanceof Expr\Match_
            || ($node instanceof Expr\Array_ && $node->items !== []);

        return NodeIndex::find([$statement], $holdsLayout) !== [];
    }

    /**
     * @param  Node  $statement
     * @return bool
     */
    private static function takesManyArguments(Node $statement): bool
    {
        $takesMany = static fn (Node $node): bool => $node instanceof CallLike && ! $node->isPartialFunctionApplication()
            && count($node->getArgs()) > self::ARGUMENT_LIMIT;

        return NodeIndex::find([$statement], $takesMany) !== [];
    }

    /**
     * The code on one line, without the comma after a last argument; null when a line break stands where only a user
     * can remove it, such as before a call of a chain.
     */
    private static function withoutLineBreaks(string $code): string|null
    {
        $tokens = array_slice(PhpToken::tokenize('<?php '.$code), 1);
        $joined = '';

        foreach ($tokens as $index => $token) {
            $isBreak = $token->id === T_WHITESPACE && str_contains($token->text, "\n");

            if (! $isBreak) {
                if (str_contains($token->text, "\n") || $token->is([T_COMMENT, T_DOC_COMMENT])) {
                    return null;
                }

                $joined .= $token->text;

                continue;
            }

            $before = $tokens[$index - 1]->text ?? '';
            $after = $tokens[$index + 1]->text ?? '';

            if (in_array($before, self::BREAKING_TOKENS, true) || in_array($after, self::BREAKING_TOKENS, true)) {
                return null;
            }

            if ($after === ')') {
                $joined = rtrim($joined, ',');
            } elseif ($before !== '(') {
                $joined .= ' ';
            }
        }

        return $joined;
    }

    /**
     * The statement with the arguments of its widest call one per line; null when they stand so already, fit on their
     * line, or one of them runs over several lines.
     */
    private static function wrapped(Node $statement, string $code, int $start, int $end, string $indent): string|null
    {
        $call = self::callToWrap($statement);

        if ($call === null || self::standsOnePerLine($call)) {
            return null;
        }

        $arguments = [];

        foreach ($call->getArgs() as $argument) {
            $text = substr($code, $argument->getStartFilePos(), $argument->getEndFilePos() + 1 - $argument->getStartFilePos());

            if (str_contains($text, "\n")) {
                return null;
            }

            $arguments[] = "{$indent}    {$text},\n";
        }

        $open = strrpos(substr($code, 0, $call->getArgs()[0]->getStartFilePos()), '(');
        $head = substr($code, $start, $open + 1 - $start);
        $tail = substr($code, $call->getEndFilePos(), $end - $call->getEndFilePos());

        if (str_contains($head, "\n") || str_contains($tail, "\n")) {
            return null;
        }

        return $head."\n".implode('', $arguments).$indent.$tail;
    }

    /**
     * The call of the statement whose arguments go one per line: the first with more than five, or the one built with
     * new that a returned or yielded call takes over several lines; null for none.
     */
    private static function callToWrap(Node $statement): CallLike|null
    {
        $call = self::callOf($statement);
        $passed = array_map(static fn (Node\Arg $argument): Expr => $argument->value, $call?->getArgs() ?? []);

        foreach ([
            $call,
            ...$passed,
        ] as $candidate) {
            if (! $candidate instanceof CallLike || $candidate->isPartialFunctionApplication()) {
                continue;
            }

            $isSpread = $candidate->getEndLine() > $candidate->getStartLine() && $candidate instanceof Expr\New_;
            $count = count($candidate->getArgs());

            if ($count > self::ARGUMENT_LIMIT || ($isSpread && $count > 2)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Whether each argument of the call starts on a line of its own.
     */
    private static function standsOnePerLine(CallLike $call): bool
    {
        $lines = array_map(static fn (Node\Arg $argument): int => $argument->getStartLine(), $call->getArgs());
        $isBelowName = ($lines[0] ?? 0) > $call->getStartLine();

        return $isBelowName && count(array_unique($lines)) === count($lines);
    }

    /**
     * The spaces before the code at the position, when nothing else stands before it on its line.
     */
    private static function indentAt(string $code, int $position): string
    {
        $before = substr($code, 0, $position);
        $lineStart = (int) strrpos("\n{$before}", "\n");

        return substr($before, $lineStart);
    }
}
