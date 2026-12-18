<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Illuminate\Support\Str;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;

final class IfQuestionName
{
    /** @return array{name: string, negated: bool} */
    public static function for(Expr $condition): array
    {
        $numericInput = self::invalidNumericInput($condition);

        if ($numericInput !== null) {
            return [
                'name' => 'isValid'.ucfirst($numericInput),
                'negated' => true,
            ];
        }

        $negated = $condition instanceof Expr\BooleanNot;
        $question = $negated ? $condition->expr : $condition;

        return [
            'name' => self::suggest($question),
            'negated' => $negated,
        ];
    }

    /**
     * @param  Expr  $condition
     * @return string
     */
    private static function suggest(Expr $condition): string
    {
        return match (true) {
            $condition instanceof Expr\FuncCall && $condition->name instanceof Name => self::functionName($condition),
            $condition instanceof Expr\Instanceof_ && $condition->class instanceof Name => 'is'.$condition->class->getLast(),
            $condition instanceof Expr\PropertyFetch && $condition->name instanceof Identifier => self::propertyName($condition->name->name),
            $condition instanceof Expr\Isset_ && count($condition->vars) === 1 => 'has'.self::subject($condition->vars[0]),
            $condition instanceof Expr\Empty_ => 'is'.self::subject($condition->expr).'Empty',
            $condition instanceof Expr\BinaryOp => self::comparisonName($condition),
            default => '',
        };
    }

    /**
     * @param  Expr\FuncCall  $call
     * @return string
     */
    private static function functionName(Expr\FuncCall $call): string
    {
        $argument = $call->args[0] ?? null;
        $value = $argument instanceof Arg ? $argument->value : null;
        $subject = $value === null ? '' : self::subject($value);
        $function = $call->name instanceof Name ? $call->name->getLast() : '';

        return match ($function) {
            'is_array' => 'is'.$subject.'Array',
            'is_bool' => 'is'.$subject.'Boolean',
            'is_int' => 'is'.$subject.'Integer',
            'is_string' => 'is'.$subject.'Text',
            'is_float', 'is_numeric' => 'is'.$subject.'Numeric',
            'is_resource' => 'is'.$subject.'Resource',
            'is_object' => 'is'.$subject.'Object',
            'is_callable' => 'is'.$subject.'Callable',
            'is_file' => 'is'.$subject.'File',
            'is_dir' => 'is'.$subject.'Folder',
            'file_exists' => 'has'.$subject.'File',
            'is_writable' => 'is'.$subject.'Writable',
            'is_readable' => 'is'.$subject.'Readable',
            'is_link' => 'is'.$subject.'Link',
            'str_starts_with' => 'has'.$subject.'Prefix',
            'str_ends_with' => 'has'.$subject.'Suffix',
            'str_contains' => 'has'.$subject.'Substring',
            'preg_match' => 'matches'.$subject.'Pattern',
            'array_key_exists' => 'has'.$subject.'Key',
            'in_array' => 'contains'.$subject,
            'ctype_digit' => 'is'.$subject.'Numeric',
            default => '',
        };
    }

    /**
     * @param  Expr\BinaryOp  $condition
     * @return string
     */
    private static function comparisonName(Expr\BinaryOp $condition): string
    {
        $subject = self::subject($condition->left);
        $other = self::subject($condition->right);

        if ($condition instanceof Expr\BinaryOp\Identical || $condition instanceof Expr\BinaryOp\Equal) {
            return 'is'.$subject.'EqualTo'.$other;
        }

        if ($condition instanceof Expr\BinaryOp\NotIdentical || $condition instanceof Expr\BinaryOp\NotEqual) {
            return 'is'.$subject.'DifferentFrom'.$other;
        }

        if ($condition instanceof Expr\BinaryOp\Greater || $condition instanceof Expr\BinaryOp\GreaterOrEqual) {
            if ($condition instanceof Expr\BinaryOp\Greater) {
                return 'exceeds'.$other;
            }

            return 'is'.$subject.'AtLeast'.$other;
        }

        if ($condition instanceof Expr\BinaryOp\Smaller || $condition instanceof Expr\BinaryOp\SmallerOrEqual) {
            if ($condition instanceof Expr\BinaryOp\Smaller) {
                return 'is'.$subject.'Below'.$other;
            }

            return 'is'.$subject.'AtMost'.$other;
        }

        return '';
    }

    /**
     * @param  Expr  $expression
     * @return string
     */
    private static function subject(Expr $expression): string
    {
        return match (true) {
            $expression instanceof Expr\Variable && is_string($expression->name) => ucfirst($expression->name),
            $expression instanceof Expr\PropertyFetch && $expression->name instanceof Identifier => ucfirst($expression->name->name),
            $expression instanceof Expr\ClassConstFetch && $expression->name instanceof Identifier => ucfirst($expression->name->name),
            $expression instanceof Expr\MethodCall && $expression->name instanceof Identifier => ucfirst($expression->name->name),
            $expression instanceof Expr\FuncCall && $expression->name instanceof Name => Str::remove(' ', ucwords(str_replace('_', ' ', $expression->name->getLast()))),
            $expression instanceof Expr\ArrayDimFetch => self::subject($expression->var).'Item',
            default => 'Value',
        };
    }

    /**
     * @param  string  $property
     * @return string
     */
    private static function propertyName(string $property): string
    {
        if (preg_match('/^(?:is|has|can|needs|should)[A-Z]/', $property) === 1) {
            return $property;
        }

        return 'has'.ucfirst($property);
    }

    /**
     * @param  Expr  $condition
     * @return string|null
     */
    private static function invalidNumericInput(Expr $condition): string|null
    {
        if (! $condition instanceof Expr\BinaryOp\BooleanAnd || ! $condition->left instanceof Expr\BinaryOp\NotIdentical
            || ! $condition->right instanceof Expr\BooleanNot) {
            return null;
        }

        $call = $condition->right->expr;
        $argument = $call instanceof Expr\FuncCall ? ($call->args[0] ?? null) : null;

        $input = $condition->left->left;

        $matches = $input instanceof Expr\Variable && is_string($input->name)
            && $condition->left->right instanceof Expr\ConstFetch
            && $condition->left->right->name->toLowerString() === 'null'
            && $call instanceof Expr\FuncCall && $call->name instanceof Name && $call->name->toLowerString() === 'ctype_digit'
            && $argument instanceof Arg && $argument->value instanceof Expr\Variable
            && $argument->value->name === $input->name;

        if ($matches) {
            return $input->name;
        }

        return null;
    }
}
