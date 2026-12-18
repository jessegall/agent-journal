<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;

final class IfQuestionName
{
    /** @return array{name: Option<string>, negated: bool} */
    public static function for(Expr $condition): array
    {
        $numericInput = self::invalidNumericInput($condition);

        if ($numericInput !== null) {
            return [
                'name' => new Some('isValid'.ucfirst($numericInput)),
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
     * The name of the question the condition asks; none for a condition the tool cannot name.
     *
     * @param  Expr  $condition
     * @return Option<string>
     */
    private static function suggest(Expr $condition): Option
    {
        return match (true) {
            $condition instanceof Expr\FuncCall && $condition->name instanceof Name => self::functionName($condition, $condition->name),
            $condition instanceof Expr\Instanceof_ && $condition->class instanceof Name => new Some('is'.$condition->class->getLast()),
            $condition instanceof Expr\PropertyFetch && $condition->name instanceof Identifier => new Some(self::propertyName($condition->name->name)),
            $condition instanceof Expr\Isset_ && count($condition->vars) === 1 => new Some('has'.self::subject($condition->vars[0])),
            $condition instanceof Expr\Empty_ => new Some('is'.self::subject($condition->expr).'Empty'),
            $condition instanceof Expr\BinaryOp => self::comparisonName($condition),
            default => new None(),
        };
    }

    /**
     * The name of a question a known function asks, with the subject of its first argument when it has one; none for
     * any other function.
     *
     * @param  Expr\FuncCall  $call
     * @param  Name  $function
     * @return Option<string>
     */
    private static function functionName(Expr\FuncCall $call, Name $function): Option
    {
        $words = self::functionWordsOf($function->getLast());

        if ($words === []) {
            return new None();
        }

        $argument = $call->args[0] ?? null;
        $value = $argument instanceof Arg ? $argument->value : null;
        $subject = Option::fromValue($value)->map(self::subject(...));

        $pieces = [
            $words[0],
            ...$subject,
            ...array_slice($words, 1),
        ];

        return new Some(implode($pieces));
    }

    /**
     * The words a known function's question starts and ends with, around its subject; none for any other function.
     *
     * @param  string  $function
     * @return list<string>
     */
    private static function functionWordsOf(string $function): array
    {
        return match ($function) {
            'is_array' => [
                'is',
                'Array',
            ],
            'is_bool' => [
                'is',
                'Boolean',
            ],
            'is_int' => [
                'is',
                'Integer',
            ],
            'is_string' => [
                'is',
                'Text',
            ],
            'is_float', 'is_numeric' => [
                'is',
                'Numeric',
            ],
            'is_resource' => [
                'is',
                'Resource',
            ],
            'is_object' => [
                'is',
                'Object',
            ],
            'is_callable' => [
                'is',
                'Callable',
            ],
            'is_file' => [
                'is',
                'File',
            ],
            'is_dir' => [
                'is',
                'Folder',
            ],
            'file_exists' => [
                'has',
                'File',
            ],
            'is_writable' => [
                'is',
                'Writable',
            ],
            'is_readable' => [
                'is',
                'Readable',
            ],
            'is_link' => [
                'is',
                'Link',
            ],
            'str_starts_with' => [
                'has',
                'Prefix',
            ],
            'str_ends_with' => [
                'has',
                'Suffix',
            ],
            'str_contains' => [
                'has',
                'Substring',
            ],
            'preg_match' => [
                'matches',
                'Pattern',
            ],
            'array_key_exists' => [
                'has',
                'Key',
            ],
            'in_array' => ['contains'],
            'ctype_digit' => [
                'is',
                'Numeric',
            ],
            default => [],
        };
    }

    /**
     * The name of the question a comparison asks; none for a comparison the tool cannot name.
     *
     * @param  Expr\BinaryOp  $condition
     * @return Option<string>
     */
    private static function comparisonName(Expr\BinaryOp $condition): Option
    {
        $subject = self::subject($condition->left);
        $other = self::subject($condition->right);

        if ($condition instanceof Expr\BinaryOp\Identical || $condition instanceof Expr\BinaryOp\Equal) {
            return new Some('is'.$subject.'EqualTo'.$other);
        }

        if ($condition instanceof Expr\BinaryOp\NotIdentical || $condition instanceof Expr\BinaryOp\NotEqual) {
            return new Some('is'.$subject.'DifferentFrom'.$other);
        }

        if ($condition instanceof Expr\BinaryOp\Greater || $condition instanceof Expr\BinaryOp\GreaterOrEqual) {
            if ($condition instanceof Expr\BinaryOp\Greater) {
                return new Some('exceeds'.$other);
            }

            return new Some('is'.$subject.'AtLeast'.$other);
        }

        if ($condition instanceof Expr\BinaryOp\Smaller || $condition instanceof Expr\BinaryOp\SmallerOrEqual) {
            if ($condition instanceof Expr\BinaryOp\Smaller) {
                return new Some('is'.$subject.'Below'.$other);
            }

            return new Some('is'.$subject.'AtMost'.$other);
        }

        return new None();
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
