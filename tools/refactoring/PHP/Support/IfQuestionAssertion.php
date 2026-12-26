<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\Option;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\PrettyPrinter\Standard;
use Tests\Support\ScanCache\ParsedFile;

final class IfQuestionAssertion
{
    /**
     * @return list<string>
     */
    public static function for(Expr $question, bool $isInverted): array
    {
        $yes = self::typesWhen($question, ! $isInverted);
        $no = self::typesWhen($question, $isInverted);
        $tags = [];

        foreach ([
            'true' => $yes,
            'false' => $no,
        ] as $answer => $assertions) {
            $opposite = $answer === 'true' ? $no : $yes;

            foreach ($assertions as $subject => $type) {
                $other = $opposite[$subject] ?? null;

                if ($answer === 'false' && self::negates($type, $other)) {
                    continue;
                }

                $written = self::assertedType($type, $other === null);

                $tags[] = "@phpstan-assert-if-{$answer} {$written} {$subject}";
            }
        }

        return $tags;
    }

    /**
     * The type as an assert tag writes it: its negation first, then = for an assertion that holds one way only.
     */
    private static function assertedType(string $type, bool $isOneWay): string
    {
        $pieces = [];
        $native = $type;

        if (str_starts_with($type, '!')) {
            $pieces[] = '!';

            $native = substr($type, 1);
        }

        if ($isOneWay) {
            $pieces[] = '=';
        }

        $pieces[] = self::documentedType($native);

        return implode($pieces);
    }

    /**
     * @param  string  $native
     * @return string
     */
    public static function documentedType(string $native): string
    {
        if ($native === 'array') {
            return 'array<array-key, mixed>';
        }

        return (string) preg_replace_callback('/\\\\[A-Za-z_][A-Za-z0-9_\\\\]*/', self::withTemplates(...), $native);
    }

    /**
     * @param  array<string>  $token  the matched class name at 0
     * @return string
     */
    private static function withTemplates(array $token): string
    {
        $type = $token[0];
        $name = ltrim($type, '\\');

        if (! ParsedFile::isLoadable($name)) {
            return $type;
        }

        $arity = ParsedFile::reflectionOf($name)->documentationComment()->map(self::templateCountOf(...))->getOrElse(0);

        if ($arity > 0) {
            return $type.'<'.implode(', ', array_fill(0, $arity, '*')).'>';
        }

        return $type;
    }

    /**
     * The number of templates the doc comment declares.
     */
    private static function templateCountOf(string $comment): int
    {
        return (int) preg_match_all('/@template(?:-covariant|-contravariant)?\s+\w+/', $comment);
    }

    /**
     * @param  string  $type
     * @param  string|null  $other
     * @return bool
     */
    private static function negates(string $type, string|null $other = null): bool
    {
        return $type === '!'.$other || $other === '!'.$type;
    }

    /**
     * @return array<string, string>
     */
    private static function typesWhen(Expr $condition, bool $holds): array
    {
        if ($condition instanceof Expr\BooleanNot) {
            return self::typesWhen($condition->expr, ! $holds);
        }

        $isAnd = $condition instanceof Expr\BinaryOp\BooleanAnd || $condition instanceof Expr\BinaryOp\LogicalAnd;
        $isOr = $condition instanceof Expr\BinaryOp\BooleanOr || $condition instanceof Expr\BinaryOp\LogicalOr;

        if (($holds && $isAnd) || (! $holds && $isOr)) {
            return self::typesWhen($condition->left, $holds) + self::typesWhen($condition->right, $holds);
        }

        if ($condition instanceof Expr\Instanceof_ && $condition->class instanceof Name) {
            $type = new Standard()->prettyPrint([$condition->class]);

            return self::assertion($condition->expr, $holds ? $type : '!'.$type);
        }

        if ($condition instanceof Expr\FuncCall && $condition->name instanceof Name) {
            return self::functionAssertion($condition, $holds);
        }

        if ($condition instanceof Expr\BinaryOp\Identical || $condition instanceof Expr\BinaryOp\NotIdentical) {
            return self::comparisonAssertion($condition, $holds);
        }

        return [];
    }

    /**
     * @return array<string, string>
     */
    private static function functionAssertion(Expr\FuncCall $condition, bool $holds): array
    {
        $argument = $condition->args[0] ?? null;

        if (! $condition->name instanceof Name || ! $argument instanceof Arg) {
            return [];
        }

        $type = match ($condition->name->getLast()) {
            'is_array' => 'array<array-key, mixed>',
            'is_bool' => 'bool',
            'is_float' => 'float',
            'is_int' => 'int',
            'is_string' => 'string',
            'is_null' => 'null',
            'is_object' => 'object',
            'is_resource' => 'resource',
            default => null,
        };

        if ($type === null) {
            return [];
        }

        return self::assertion($argument->value, $holds ? $type : '!'.$type);
    }

    /**
     * @return array<string, string>
     */
    private static function comparisonAssertion(Expr\BinaryOp\Identical|Expr\BinaryOp\NotIdentical $condition, bool $holds): array
    {
        $type = self::literalType($condition->right);
        $subject = $condition->left;

        if ($type === null) {
            $type = self::literalType($condition->left);
            $subject = $condition->right;
        }

        if ($type === null) {
            return [];
        }

        $identical = $condition instanceof Expr\BinaryOp\Identical;

        return self::assertion($subject, $identical === $holds ? $type : '!'.$type);
    }

    /**
     * @param  Expr  $value
     * @return string|null
     */
    private static function literalType(Expr $value): string|null
    {
        if ($value instanceof Expr\Array_ && $value->items === []) {
            return 'array{}';
        }

        if ($value instanceof String_ && Option::fromValue($value->value)->isEmpty()) {
            return "''";
        }

        if ($value instanceof Expr\ConstFetch && in_array($value->name->toLowerString(), [
            'null',
            'true',
            'false',
        ], true)) {
            return $value->name->toLowerString();
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private static function assertion(Expr $subject, string $type): array
    {
        if ($subject instanceof Expr\Variable && is_string($subject->name) && $subject->name !== 'this') {
            return ['$'.$subject->name => $type];
        }

        if ($subject instanceof Expr\PropertyFetch && $subject->var instanceof Expr\Variable
            && $subject->var->name === 'this' && $subject->name instanceof Identifier) {
            return ['$this->'.$subject->name->name => $type];
        }

        return [];
    }
}
