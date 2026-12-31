<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Fit\Trial;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Filesystem\Filesystem;
use PhpParser\ErrorHandler\Collecting;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

/**
 * Finds the classes, methods and constants of the journal that a file uses and that are not there. It judges only what
 * the code states: a call on a value whose type it does not write is left alone.
 */
final readonly class MissingCallFinder
{
    public function __construct(private string $base, private Filesystem $files) {}

    /**
     * Each missing class, method or constant, as Class or Class::name.
     *
     * @param  string  $code
     * @return list<string>
     */
    public function missingIn(string $code): array
    {
        $parsed = new ParserFactory()->createForNewestSupportedVersion()->parse($code, new Collecting()) ?? [];
        $nodes = new NodeTraverser(new NameResolver(null, ['replaceNodes' => true]))->traverse($parsed);
        $finder = new NodeFinder();

        $classes = $finder->findInstanceOf($nodes, Stmt\Class_::class);

        $named = $finder->find($nodes, static fn (Node $node): bool => (
            $node instanceof Expr\StaticCall || $node instanceof Expr\ClassConstFetch || $node instanceof Expr\New_
        ));

        $missing = [
            ...array_map($this->missingBy(...), $named),
            ...array_merge([], ...array_map($this->missingCallsOf(...), $classes)),
        ];

        $names = array_merge([], ...array_map(static fn (Option $one): array => [...$one], $missing));

        return array_values(array_unique($names));
    }

    /**
     * What a static call, a constant or a new names that is not there; none when it all is.
     *
     * @param  Node  $node
     * @return Option<string>
     */
    private function missingBy(Node $node): Option
    {
        $isNaming = $node instanceof Expr\StaticCall || $node instanceof Expr\ClassConstFetch
            || $node instanceof Expr\New_;

        if (! $isNaming || ! $node->class instanceof Name || ! $this->isJournalName($node->class->toString())) {
            return new None();
        }

        $name = $node->class->toString();

        if ($node instanceof Expr\ClassConstFetch && $node->name instanceof Node\Identifier) {
            $constant = $node->name->toString();
            $isThere = $constant === 'class' || defined("{$name}::{$constant}");

            return Option::when(! $isThere, "{$name}::{$constant}");
        }

        if (! self::isDeclared($name)) {
            return new Some($name);
        }

        if ($node instanceof Expr\StaticCall && $node->name instanceof Node\Identifier) {
            return $this->missingMethod($name, $node->name->toString(), '__callStatic');
        }

        return new None();
    }

    /**
     * The methods called on a property or a parameter whose written type does not have them.
     *
     * @param  Stmt\Class_  $class
     * @return list<Option<string>>
     */
    private function missingCallsOf(Stmt\Class_ $class): array
    {
        $finder = new NodeFinder();
        $properties = [];

        foreach ($class->getProperties() as $property) {
            foreach (self::typeOf(Option::fromValue($property->type)) as $type) {
                foreach ($property->props as $one) {
                    $properties[$one->name->toString()] = $type;
                }
            }
        }

        $promoted = array_filter(
            $class->getMethod('__construct')->params ?? [],
            static fn (Node\Param $param): bool => $param->flags !== 0,
        );

        $properties = [...$properties, ...self::typesOf($promoted)];
        $missing = [];

        foreach ($class->getMethods() as $method) {
            $params = self::typesOf($method->params);

            $calls = $finder->find($method->stmts ?? [], static fn (Node $node): bool => (
                $node instanceof Expr\MethodCall || $node instanceof Expr\NullsafeMethodCall
            ));

            foreach ($calls as $call) {
                if (! $call instanceof Expr\MethodCall && ! $call instanceof Expr\NullsafeMethodCall) {
                    continue;
                }

                foreach (self::targetTypeOf($call->var, $params, $properties) as $type) {
                    if ($this->isJournalName($type) && $call->name instanceof Node\Identifier) {
                        $missing[] = $this->missingMethod($type, $call->name->toString(), '__call');
                    }
                }
            }
        }

        return $missing;
    }

    /**
     * The method as missing; none when the class has it or answers any call.
     *
     * @param  string  $class
     * @param  string  $method
     * @param  string  $catchAll
     * @return Option<string>
     */
    private function missingMethod(string $class, string $method, string $catchAll): Option
    {
        if (! self::isDeclared($class)) {
            return new Some($class);
        }

        $isThere = method_exists($class, $method) || method_exists($class, $catchAll);

        return Option::when(! $isThere, "{$class}::{$method}");
    }

    /**
     * Whether there is a class, interface or trait of the name.
     */
    private static function isDeclared(string $name): bool
    {
        return class_exists($name) || interface_exists($name) || trait_exists($name);
    }

    /**
     * The written class of the variable or own property a method is called on; none when none is written.
     *
     * @param  Expr  $on
     * @param  array<string, string>  $params
     * @param  array<string, string>  $properties
     * @return Option<string>
     */
    private static function targetTypeOf(Expr $on, array $params, array $properties): Option
    {
        if ($on instanceof Expr\Variable && is_string($on->name)) {
            return Option::fromArraysValue($params, $on->name);
        }

        $isOwnProperty = $on instanceof Expr\PropertyFetch && $on->var instanceof Expr\Variable
            && $on->var->name === 'this' && $on->name instanceof Node\Identifier;

        if (! $isOwnProperty) {
            return new None();
        }

        return Option::fromArraysValue($properties, $on->name->toString());
    }

    /**
     * The one class of each parameter that writes one, by the name of the parameter.
     *
     * @param  array<Node\Param>  $params
     * @return array<string, string>
     */
    private static function typesOf(array $params): array
    {
        $types = [];

        foreach ($params as $param) {
            if (! $param->var instanceof Expr\Variable || ! is_string($param->var->name)) {
                continue;
            }

            foreach (self::typeOf(Option::fromValue($param->type)) as $type) {
                $types[$param->var->name] = $type;
            }
        }

        return $types;
    }

    /**
     * The one class a type names; none for a scalar or a union.
     *
     * @param  Option<Node>  $type
     * @return Option<string>
     */
    private static function typeOf(Option $type = new None()): Option
    {
        foreach ($type as $written) {
            $named = $written instanceof Node\NullableType ? $written->type : $written;

            if ($named instanceof Name) {
                return new Some($named->toString());
            }
        }

        return new None();
    }

    /**
     * Whether the name is one of the journal's own code.
     */
    private function isJournalName(string $name): bool
    {
        if (str_starts_with($name, 'App\\') || str_starts_with($name, 'Domain\\Core\\')) {
            return true;
        }

        $parts = explode('\\', $name);

        return count($parts) > 2 && $parts[0] === 'Domain'
            && $this->files->isDirectory("{$this->base}/domain/{$parts[1]}");
    }
}
