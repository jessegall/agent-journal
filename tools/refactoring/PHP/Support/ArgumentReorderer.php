<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use PhpParser\Comment\Doc;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassMethod;

/**
 * Puts a method's parameters in a new order and moves its @param lines and the arguments of its calls with them.
 */
final readonly class ArgumentReorderer
{
    /**
     * Puts the method's parameters and their @param lines in the order, given by their old places, and the arguments of
     * each call with them.
     *
     * @param  ClassMethod  $method
     * @param  list<int>  $order
     * @param  list<New_|StaticCall|MethodCall>  $calls
     * @return void
     */
    public static function reorder(ClassMethod $method, array $order, array $calls): void
    {
        $method->params = array_map(static fn (int $position): Param => $method->params[$position], $order);

        self::reorderParameterTags($method);

        foreach ($calls as $call) {
            self::reorderArguments($call, $method, $order);
        }
    }

    /**
     * Whether every call is plain: none passed on as a callable, none with spread arguments.
     *
     * @param  list<New_|StaticCall|MethodCall>  $calls
     * @return bool
     */
    public static function arePlain(array $calls): bool
    {
        foreach ($calls as $call) {
            if ($call->isPartialFunctionApplication() || array_any($call->getArgs(), self::isSpread(...))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Puts the @param lines of the method's doc comment in the order of its parameters.
     */
    private static function reorderParameterTags(ClassMethod $method): void
    {
        $comment = $method->getDocComment()?->getText();

        if ($comment === null) {
            return;
        }

        $types = DocumentationComment::parameterTypesOf($comment);
        $ordered = [];

        foreach ($method->params as $parameter) {
            foreach (self::nameOf($parameter) as $name) {
                if (isset($types[$name])) {
                    $ordered[$name] = $types[$name];
                }
            }
        }

        if ($ordered !== []) {
            $method->setDocComment(new Doc(DocumentationComment::withParameters($comment, $ordered)));
        }
    }

    /**
     * Whether the argument spreads a list.
     */
    private static function isSpread(Arg $argument): bool
    {
        return $argument->unpack;
    }

    /**
     * Puts the call's arguments in the new order: each given argument goes to its parameter's new place, and stays
     * positional while every place before it is filled, else it is written as a named argument.
     *
     * @param  New_|StaticCall|MethodCall  $call
     * @param  ClassMethod  $method  with its parameters in their new order
     * @param  list<int>  $order
     * @return void
     */
    private static function reorderArguments(New_|StaticCall|MethodCall $call, ClassMethod $method, array $order): void
    {
        $arguments = $call->getArgs();
        $positional = array_values(array_filter($arguments, static fn (Arg $argument): bool => $argument->name === null));
        $named = array_values(array_filter($arguments, static fn (Arg $argument): bool => $argument->name !== null));
        $placed = [];

        foreach ($order as $new => $old) {
            if (isset($positional[$old])) {
                $placed[$new] = $positional[$old];
            }
        }

        $call->args = [
            ...self::placedArguments($placed, $method),
            ...$named,
        ];
    }

    /**
     * The placed arguments in the order of their new places: positional up to the first place left empty, named after.
     *
     * @param  array<int, Arg>  $placed
     * @param  ClassMethod  $method  with its parameters in their new order
     * @return list<Arg>
     */
    private static function placedArguments(array $placed, ClassMethod $method): array
    {
        ksort($placed);

        $arguments = [];
        $isPositional = true;

        foreach ($placed as $new => $argument) {
            $isPositional = $isPositional && $new === count($arguments);

            if (! $isPositional) {
                foreach (self::nameOf($method->params[$new]) as $name) {
                    $argument = new Arg($argument->value, name: new Identifier($name));
                }
            }

            $arguments[] = $argument;
        }

        return $arguments;
    }

    /**
     * The parameter's name without its dollar sign; none for a name the code works out.
     *
     * @param  Param  $parameter
     * @return Option<string>
     */
    private static function nameOf(Param $parameter): Option
    {
        $variable = $parameter->var;

        if ($variable instanceof Variable && is_string($variable->name)) {
            return new Some($variable->name);
        }

        return new None();
    }
}
