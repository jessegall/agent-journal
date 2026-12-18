<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;

/**
 * Finds the public and private yes-or-no methods under a negative name whose whole body returns a negation: ! X,
 * filterNot(...)->isDefined() or filter(...)->isEmpty(). A name counts as negative only when it is sure: it starts
 * with Not or No after its question word, or it is the name of what it negates with a negating start (Un, In, Dis,
 * Non...) or a negative word in place of a positive one (Off for On, Hidden for Visible...).
 */
final class NegativeQuestionReader
{
    /**
     * A name that asks a question: its question word and the rest.
     */
    private const string QUESTION_NAME = '/^(is|has|can|should|was|does|needs)([A-Z]\w*)$/';

    /**
     * The rest of a question's name that starts with Not or No.
     */
    private const string NOT_NAME = '/^(?:Not|No)([A-Z]\w*)$/';

    /**
     * The starts that make a word its opposite, such as un in unread.
     */
    private const array NEGATING_STARTS = [
        'un',
        'in',
        'im',
        'il',
        'ir',
        'dis',
        'non',
        'not',
        'no',
    ];

    /**
     * The negative words by the positive word they stand in for, such as off in offline for on in online.
     */
    private const array OPPOSITES = [
        'off' => 'on',
        'disabled' => 'enabled',
        'hidden' => 'visible',
        'missing' => 'present',
        'absent' => 'present',
        'closed' => 'open',
    ];

    /**
     * Every such method of the class.
     *
     * @param  ClassLike  $class
     * @return list<NegativeQuestion>
     */
    public static function questionsOf(ClassLike $class): array
    {
        $questions = [];

        foreach ($class->getMethods() as $method) {
            $question = self::questionOf($method);
            $isOfferedPair = $question !== null && $method->isPublic() && $class->getMethod($question->positiveName) !== null;

            if ($question !== null && ! $isOfferedPair) {
                $questions[] = $question;
            }
        }

        return $questions;
    }

    /**
     * The method as a negative question; none when it is no such method.
     */
    private static function questionOf(ClassMethod $method): NegativeQuestion|null
    {
        $statement = count($method->stmts ?? []) === 1 ? $method->stmts[0] : null;
        $isVisible = $method->isPublic() || $method->isPrivate();
        $isNamed = preg_match(self::QUESTION_NAME, $method->name->toString(), $words) === 1;

        if (! $isVisible || ! $isNamed || ! self::returnsYesOrNo($method) || ! $statement instanceof Return_) {
            return null;
        }

        $negation = $statement->expr === null ? null : self::negationOf($statement->expr);
        $positiveName = $negation === null ? null : self::positiveNameOf($words[1], $words[2], $negation[1]);

        if ($positiveName === null) {
            return null;
        }

        return new NegativeQuestion($method, $positiveName, $negation[0]);
    }

    /**
     * Whether the method declares that it returns a yes or no.
     */
    private static function returnsYesOrNo(ClassMethod $method): bool
    {
        return $method->returnType instanceof Identifier && $method->returnType->toLowerString() === 'bool';
    }

    /**
     * What a negation negates, as ! X gives it, with the name of the question it asks; none when the expression is no
     * negation.
     *
     * @param  Expr  $expression
     * @return array{Expr|null, string|null}|null
     */
    private static function negationOf(Expr $expression): array|null
    {
        if ($expression instanceof BooleanNot) {
            return [
                $expression->expr,
                self::calledNameOf($expression->expr),
            ];
        }

        $filter = $expression instanceof MethodCall ? $expression->var : null;
        $called = $expression instanceof MethodCall && $expression->name instanceof Identifier ? $expression->name->toString() : '';
        $filters = $filter instanceof MethodCall && $filter->name instanceof Identifier ? $filter->name->toString() : '';
        $isNegatedOption = ($filters === 'filterNot' && $called === 'isDefined') || ($filters === 'filter' && $called === 'isEmpty');

        if (! $isNegatedOption) {
            return null;
        }

        return [
            null,
            self::predicateNameOf($filter),
        ];
    }

    /**
     * The name of what the expression reads: a method, a function, a property or a local.
     */
    private static function calledNameOf(Expr $expression): string|null
    {
        $name = match (true) {
            $expression instanceof MethodCall, $expression instanceof NullsafeMethodCall,
            $expression instanceof StaticCall, $expression instanceof PropertyFetch,
            $expression instanceof NullsafePropertyFetch, $expression instanceof StaticPropertyFetch => $expression->name,
            $expression instanceof FuncCall => $expression->name,
            $expression instanceof Variable => $expression->name,
            default => null,
        };

        return match (true) {
            is_string($name) => $name,
            $name instanceof Identifier => $name->toString(),
            $name instanceof Name => $name->getLast(),
            default => null,
        };
    }

    /**
     * The name of the question the filter hands its value to: a method or function handed on, or the call an arrow
     * function makes.
     */
    private static function predicateNameOf(MethodCall $filter): string|null
    {
        $argument = $filter->getRawArgs()[0] ?? null;
        $predicate = $argument instanceof Arg ? $argument->value : null;

        return match (true) {
            $predicate instanceof CallLike && $predicate->isPartialFunctionApplication() => self::calledNameOf($predicate),
            $predicate instanceof ArrowFunction => self::calledNameOf($predicate->expr),
            default => null,
        };
    }

    /**
     * The positive name of a question with this question word and rest, which negates the asked name, such as equals for
     * doesNotEqual; none when the name is not surely negative.
     */
    private static function positiveNameOf(string $questionWord, string $rest, string|null $calledName): string|null
    {
        $isNotName = preg_match(self::NOT_NAME, $rest, $positive) === 1;

        if ($isNotName && $questionWord === 'does') {
            return lcfirst("{$positive[1]}s");
        }

        if ($isNotName) {
            return $questionWord.$positive[1];
        }

        if ($calledName === null) {
            return null;
        }

        $calledRest = preg_match(self::QUESTION_NAME, $calledName, $found) === 1 ? $found[2] : ucfirst($calledName);

        if (self::isOpposite(strtolower($rest), strtolower($calledRest))) {
            return $questionWord.$calledRest;
        }

        return null;
    }

    /**
     * Whether the negative rest of a name is the positive one made its opposite.
     */
    private static function isOpposite(string $negative, string $positive): bool
    {
        foreach (self::NEGATING_STARTS as $start) {
            if ($negative === $start.$positive) {
                return true;
            }
        }

        foreach (self::OPPOSITES as $negativeWord => $positiveWord) {
            $at = strpos($positive, $positiveWord);
            $isSwapped = $at !== false && substr_replace($positive, $negativeWord, $at, strlen($positiveWord)) === $negative;

            if ($isSwapped) {
                return true;
            }
        }

        return false;
    }
}
