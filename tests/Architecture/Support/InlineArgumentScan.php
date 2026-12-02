<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;

/**
 * The arguments of a file's calls that work something out inline: a call spread over several lines, a call that builds
 * a string from several values, or a call with arguments inside a call that is spread over several lines. A message an
 * exception's factory builds for new self() is that factory's own work and passes.
 *
 * @implements FileScan<array{line: int, fault: string}>
 */
final readonly class InlineArgumentScan implements FileScan
{
    private const int BUILT_STRING_VALUE_MINIMUM = 2;

    public function key(): string
    {
        return 'inline-arguments-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        return array_map(
            fn (array $found) => ['line' => $found['argument']->value->getStartLine(), 'fault' => $found['fault']],
            self::inlineArgumentsIn($file->statements),
        );
    }

    /**
     * Every inline argument of the statements with the call it is passed to and what it is; the argument hoister of
     * tools/refactoring/hoist-arguments.php moves exactly these.
     *
     * @param  array<Node>  $statements
     * @return list<array{argument: Node\Arg, call: CallLike, fault: string}>
     */
    public static function inlineArgumentsIn(array $statements): array
    {
        $found = [];

        foreach (new NodeFinder()->findInstanceOf($statements, CallLike::class) as $call) {
            if ($call->isFirstClassCallable() || self::buildsItself($call)) {
                continue;
            }

            foreach ($call->getArgs() as $argument) {
                $fault = self::faultOf($argument->value, self::spreadsArguments($call));

                if ($fault !== null) {
                    $found[] = ['argument' => $argument, 'call' => $call, 'fault' => $fault];
                }
            }
        }

        return $found;
    }

    private static function faultOf(Expr $value, bool $isInSpreadCall): string|null
    {
        if (self::isConstant($value)) {
            return null;
        }

        if (self::isCall($value) && $value->getEndLine() > $value->getStartLine()) {
            return 'a call over several lines passed as an argument: name it as a private method';
        }

        if (self::isCall($value) && self::buildsString($value)) {
            return 'a call building a string from several values passed as an argument: name it as a private method';
        }

        if ($isInSpreadCall && self::isCall($value) && ! $value->isFirstClassCallable() && $value->getArgs() !== []) {
            return 'a call with arguments inside a call over several lines: bind it to a local variable or name it as a private method';
        }

        return null;
    }

    /**
     * Whether the call's arguments run over several lines and there are several of them: one argument wrapped in a
     * call, such as new JsonResponse(...), is not a list of work.
     */
    private static function spreadsArguments(CallLike $call): bool
    {
        $arguments = $call->getArgs();

        if (count($arguments) < 2) {
            return false;
        }

        $lastLine = max(array_map(fn (Node\Arg $argument) => $argument->getEndLine(), $arguments));

        return $lastLine > self::nameLineOf($call);
    }

    /**
     * The line the call's name stands on, so a chain before it does not count as its arguments.
     */
    private static function nameLineOf(CallLike $call): int
    {
        return match (true) {
            $call instanceof MethodCall, $call instanceof NullsafeMethodCall, $call instanceof StaticCall,
            $call instanceof FuncCall => $call->name->getEndLine(),
            $call instanceof New_ => $call->class->getEndLine(),
            default => $call->getStartLine(),
        };
    }

    /**
     * Whether the expression holds no variable and calls only on constants: a literal, a class name, an enum case, an
     * array of them, or a call that takes only those, such as a grammar rule written as OptionGrammar::valued('-d') or
     * $this->flags('-a').
     */
    private static function isConstant(Node $value): bool
    {
        if ($value instanceof Node\Scalar || $value instanceof Expr\ConstFetch || $value instanceof Expr\ClassConstFetch) {
            return ! $value instanceof InterpolatedString;
        }

        if ($value instanceof Expr\Array_) {
            return array_all($value->items, fn (Node\ArrayItem $item) => self::isConstant($item->value)
                && ($item->key === null || self::isConstant($item->key)));
        }

        if ($value instanceof Expr\UnaryMinus) {
            return self::isConstant($value->expr);
        }

        if (! $value instanceof CallLike || $value->isFirstClassCallable()
            || ! array_all($value->getArgs(), fn (Node\Arg $argument) => self::isConstant($argument->value))) {
            return false;
        }

        return match (true) {
            $value instanceof FuncCall => $value->name instanceof Node\Name,
            $value instanceof StaticCall, $value instanceof New_ => $value->class instanceof Node\Name,
            $value instanceof MethodCall => self::isConstant($value->var) || self::isThis($value->var),
            default => false,
        };
    }

    private static function isThis(Expr $value): bool
    {
        return $value instanceof Expr\Variable && $value->name === 'this';
    }

    /**
     * Whether the call is an exception factory's new self() or new static(), whose message it builds is its own work.
     */
    private static function buildsItself(CallLike $call): bool
    {
        return $call instanceof New_ && $call->class instanceof Node\Name
            && in_array($call->class->toString(), ['self', 'static'], true);
    }

    /**
     * @phpstan-assert-if-true FuncCall|MethodCall|NullsafeMethodCall|StaticCall $value
     */
    private static function isCall(Expr $value): bool
    {
        return $value instanceof FuncCall || $value instanceof MethodCall || $value instanceof NullsafeMethodCall
            || $value instanceof StaticCall;
    }

    private static function buildsString(FuncCall|MethodCall|NullsafeMethodCall|StaticCall $call): bool
    {
        if ($call->isFirstClassCallable()) {
            return false;
        }

        foreach ($call->getArgs() as $argument) {
            if (self::valuesIn($argument->value) >= self::BUILT_STRING_VALUE_MINIMUM) {
                return true;
            }
        }

        return false;
    }

    /**
     * How many values a string expression puts together: the interpolated values of a string, or the parts of a
     * concatenation that are not plain text.
     */
    private static function valuesIn(Node $value): int
    {
        if ($value instanceof InterpolatedString) {
            return count(array_filter($value->parts, fn (Node $part) => ! $part instanceof InterpolatedStringPart));
        }

        if ($value instanceof Concat) {
            return self::valuesIn($value->left) + self::valuesIn($value->right);
        }

        return $value instanceof Node\Scalar ? 0 : 1;
    }
}
