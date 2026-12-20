<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Closure;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Locals named otherwise than what they hold: a local that holds a chain of filters is called $filters, and a local assigned once and handed to new X(...) takes
 * that parameter's name when every such call agrees on it and no other variable holds it; when two locals would take
 * the same name, each keeps the fewest leading words that set it apart in front ($loginSource, $sessionsSource).
 */
final class LocalArgumentNamer
{
    /**
     * The parameter name that says nothing of what fills it, such as the value of a Some, so no local takes it.
     */
    private const string GENERIC_NAME = 'value';

    /**
     * The name of a local that holds a chain of filters.
     */
    private const string FILTERS_NAME = 'filters';

    /**
     * Each local to rename in the method: its name, the name it takes, and the line it is assigned on.
     *
     * @param  ClassMethod  $method
     * @param  Closure(string): (list<string>|null)  $parametersOf  the constructor's parameter names of a class, null
     *                                                              when they cannot be read
     * @param  Closure(string, string): bool  $givesFilters  whether the class is one of the filters of a domain's API and
     *                                                       its method gives them back
     * @return list<array{string, string, int}>
     */
    public static function renamesIn(ClassMethod $method, Closure $parametersOf, Closure $givesFilters): array
    {
        $assignments = self::singleAssignmentsIn($method);
        $wanted = self::filtersLocalsIn($method, $assignments, $givesFilters);

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], New_::class) as $new) {
            $names = $new->class instanceof Name ? $parametersOf(self::fullNameOf($new->class)) : null;

            foreach ($names === null ? [] : $new->args as $location => $argument) {
                $local = $argument instanceof Arg && $argument->value instanceof Variable ? $argument->value->name : null;
                $parameter = $argument instanceof Arg ? ($argument->name?->toString() ?? $names[$location] ?? null) : null;

                if (is_string($local) && ! isset($wanted[$local][self::FILTERS_NAME]) && isset($assignments[$local]) && $parameter !== null && $parameter !== self::GENERIC_NAME) {
                    $wanted[$local][$parameter] = true;
                }
            }
        }

        $taken = self::variableNamesIn($method);
        $targets = array_count_values(array_map(array_key_first(...), array_values($wanted)));
        $renames = [];

        $groups = [];

        foreach ($wanted as $local => $parameters) {
            $groups[array_key_first($parameters)][] = $local;
        }

        foreach ($wanted as $local => $parameters) {
            $parameter = array_key_first($parameters);
            $keepsParameter = $targets[$parameter] === 1 || $local === $parameter;
            $name = $keepsParameter ? $parameter : self::sharedNameOf($local, $parameter, $groups[$parameter]);
            $isClear = count($parameters) === 1 && $name !== $local && ! isset($taken[$name]);

            if ($isClear) {
                $renames[] = [$local, $name, $assignments[$local]];

                $taken[$name] = true;
            }
        }

        return $renames;
    }

    /**
     * The locals that hold a chain of filters, each with the name it takes.
     *
     * @param  ClassMethod  $method
     * @param  array<string, int>  $assignments
     * @param  Closure(string, string): bool  $givesFilters
     * @return array<string, array<string, true>>
     */
    private static function filtersLocalsIn(ClassMethod $method, array $assignments, Closure $givesFilters): array
    {
        $classes = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Assign::class) as $assign) {
            $local = $assign->var instanceof Variable && is_string($assign->var->name) ? $assign->var->name : null;
            $class = self::filtersClassOf($assign->expr, $classes, $givesFilters);

            if ($class !== null && $local !== null && isset($assignments[$local])) {
                $classes[$local] = $class;
            }
        }

        return array_map(static fn (): array => [self::FILTERS_NAME => true], $classes);
    }

    /**
     * The class of the filters the chain gives back, null when it gives anything else.
     *
     * @param  Expr  $expression
     * @param  array<string, string>  $classes  the class of each local that holds filters
     * @param  Closure(string, string): bool  $givesFilters
     * @return string|null
     */
    private static function filtersClassOf(Expr $expression, array $classes, Closure $givesFilters): string|null
    {
        $isCall = $expression instanceof MethodCall || $expression instanceof StaticCall;

        if (! $isCall || ! $expression->name instanceof Identifier) {
            return null;
        }

        $class = match (true) {
            $expression instanceof StaticCall => $expression->class instanceof Name ? self::fullNameOf($expression->class) : null,
            $expression->var instanceof Variable => is_string($expression->var->name) ? $classes[$expression->var->name] ?? null : null,
            default => self::filtersClassOf($expression->var, $classes, $givesFilters),
        };

        if ($class !== null && $givesFilters($class, $expression->name->toString())) {
            return $class;
        }

        return null;
    }

    /**
     * The name of a local when other locals fill a parameter of the same name: the fewest leading words of its own name
     * that set it apart from them, then the parameter's name ($loginPath and $sessionsPath filling $source become
     * $loginSource and $sessionsSource).
     *
     * @param  string  $local
     * @param  string  $parameter
     * @param  list<string>  $group  every local filling a parameter of that name
     * @return string
     */
    private static function sharedNameOf(string $local, string $parameter, array $group): string
    {
        $longest = max(1, ...array_map(static fn (string $member): int => count(self::wordsOf($member)), $group));

        for ($count = 1; $count < $longest; $count++) {
            $prefixes = array_map(static fn (string $member): string => implode('', array_slice(self::wordsOf($member), 0, $count)), $group);

            if (count(array_unique($prefixes)) === count($group)) {
                break;
            }
        }

        return implode('', array_slice(self::wordsOf($local), 0, $count)).ucfirst($parameter);
    }

    /**
     * The words of a camel-case name, each starting where a capital letter starts one.
     *
     * @param  string  $name
     * @return list<string>
     */
    private static function wordsOf(string $name): array
    {
        $words = [''];

        foreach (str_split($name) as $character) {
            if (ctype_upper($character) && $words[count($words) - 1] !== '') {
                $words[] = '';
            }

            $words[count($words) - 1] .= $character;
        }

        return $words;
    }

    /**
     * The locals the method assigns exactly once, by name, with the line of that assignment; its parameters left out.
     *
     * @param  ClassMethod  $method
     * @return array<string, int>
     */
    private static function singleAssignmentsIn(ClassMethod $method): array
    {
        $counts = [];
        $lines = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Assign::class) as $assign) {
            $name = $assign->var instanceof Variable && is_string($assign->var->name) ? $assign->var->name : null;

            if ($name !== null) {
                $counts[$name] = ($counts[$name] ?? 0) + 1;

                $lines[$name] = $assign->getStartLine();
            }
        }

        $parameters = array_map(static fn ($parameter): string => $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '', $method->params);
        $once = array_filter($counts, static fn (int $count): bool => $count === 1);

        return array_diff_key(array_intersect_key($lines, $once), array_flip($parameters));
    }

    /**
     * Every variable name the method holds, its parameters included.
     *
     * @param  ClassMethod  $method
     * @return array<string, true>
     */
    private static function variableNamesIn(ClassMethod $method): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($method, Variable::class) as $variable) {
            if (is_string($variable->name)) {
                $names[$variable->name] = true;
            }
        }

        return $names;
    }

    /**
     * The full name a name in the code stands for.
     */
    private static function fullNameOf(Node $name): string
    {
        $resolved = $name->getAttribute('resolvedName', $name);

        if ($resolved instanceof Name) {
            return $resolved->toString();
        }

        return '';
    }
}
