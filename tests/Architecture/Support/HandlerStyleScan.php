<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\ModelResolver;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds repeated reads, inline factory reads and explicit defaults in command handlers.
 *
 * @extends ArchitectureValidator<array{rule: string, subject: string}>
 */
final readonly class HandlerStyleScan extends ArchitectureValidator
{
    public const string REPEATED_READ = 'handler-repeated-read';

    public const string CONSTRUCTOR_READ = 'handler-constructor-read';

    public const string PASSED_DEFAULT = 'handler-passed-default';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'handler-style-2';
    }

    /**
     * @return list<array{rule: string, subject: string}>
     */
    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if (! ParsedFile::matchesType($name, CommandHandler::class)) {
                continue;
            }

            $resolvers = self::resolversOf($class);

            foreach ($class->getMethods() as $method) {
                array_push($findings, ...self::findingsIn($method, $resolvers));
            }
        }

        return $findings;
    }

    /**
     * @return list<string>
     */
    private static function resolversOf(Class_ $class): array
    {
        $resolvers = [];

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            $name = self::variableOf($parameter->var);

            if ($parameter->flags !== 0 && $name !== null && self::matches($parameter->type, ModelResolver::class)) {
                $resolvers[] = $name;
            }
        }

        return $resolvers;
    }

    /**
     * @param  list<string>  $resolvers
     * @return list<array{rule: string, subject: string}>
     */
    private static function findingsIn(ClassMethod $method, array $resolvers): array
    {
        $statements = $method->stmts ?? [];
        $reads = NodeIndex::find($statements, self::isRead(...));
        $roots = self::readRoots($method);
        $seen = [];
        $findings = [];
        $name = $method->name->toString().'()';

        foreach ($reads as $read) {
            if ($read instanceof Assign) {
                $variable = self::variableOf($read->var);

                if ($variable !== null && self::isRecord($read->expr, $roots, $resolvers)) {
                    $roots[$variable] = Model::class;
                }

                continue;
            }

            if ($read instanceof StaticCall && ModelCallList::isConstructor($read)) {
                array_push($findings, ...self::defaultsIn($read, $name));

                continue;
            }

            if (! $read instanceof PropertyFetch && ! $read instanceof NullsafePropertyFetch
                && ! $read instanceof MethodCall && ! $read instanceof NullsafeMethodCall) {
                continue;
            }

            if ($read->var instanceof StaticCall && ModelCallList::isNamedConstructor($read->var)) {
                $findings[] = self::finding(self::CONSTRUCTOR_READ, $name, self::callName($read->var));

                continue;
            }

            $path = self::readPath($read, $roots);

            if ($path === null) {
                continue;
            }

            if (isset($seen[$path])) {
                $findings[] = self::finding(self::REPEATED_READ, $name, $path);
            }

            $seen[$path] = true;
        }

        return $findings;
    }

    private static function isRead(Node $node): bool
    {
        $parent = $node->getAttribute('parent');

        if ($parent instanceof Assign && $parent->var === $node) {
            return false;
        }

        return $node instanceof Assign || $node instanceof PropertyFetch || $node instanceof NullsafePropertyFetch
            || $node instanceof StaticCall || $node instanceof MethodCall || $node instanceof NullsafeMethodCall;
    }

    /**
     * @return array<string, class-string>
     */
    private static function readRoots(ClassMethod $method): array
    {
        $roots = [];

        foreach ($method->params as $parameter) {
            $name = self::variableOf($parameter->var);

            if ($name === null) {
                continue;
            }

            if (self::matches($parameter->type, Command::class)) {
                $roots[$name] = Command::class;
            }

            if (self::matches($parameter->type, Model::class)) {
                $roots[$name] = Model::class;
            }
        }

        return $roots;
    }

    private static function matches(Node|null $type, string $base): bool
    {
        if ($type instanceof NullableType) {
            return self::matches($type->type, $base);
        }

        return $type instanceof Name && ParsedFile::matchesType($type->toString(), $base);
    }

    /**
     * @param  array<string, class-string>  $roots
     * @param  list<string>  $resolvers
     */
    private static function isRecord(Expr $expression, array $roots, array $resolvers): bool
    {
        if ($expression instanceof Variable) {
            return ($roots[self::variableOf($expression) ?? ''] ?? '') === Model::class;
        }

        if ($expression instanceof New_ && $expression->class instanceof Name) {
            return self::matches($expression->class, Model::class);
        }

        if ($expression instanceof StaticCall) {
            return ModelCallList::isConstructor($expression);
        }

        if (! $expression instanceof MethodCall || ! $expression->name instanceof Identifier) {
            return false;
        }

        $name = $expression->name->toString();

        if ($name === 'get' && $expression->var instanceof MethodCall) {
            return self::isRecord($expression->var, $roots, $resolvers);
        }

        if ($name !== 'resolve') {
            return false;
        }

        $receiver = $expression->var;

        while ($receiver instanceof MethodCall) {
            $receiver = $receiver->var;
        }

        return $receiver instanceof PropertyFetch && $receiver->name instanceof Identifier
            && self::variableOf($receiver->var) === 'this'
            && in_array($receiver->name->toString(), $resolvers, true);
    }

    /**
     * @param  array<string, class-string>  $roots
     */
    private static function readPath(Node $read, array $roots): string|null
    {
        if ($read instanceof MethodCall && $read->name instanceof Identifier) {
            $variable = self::variableOf($read->var);

            if ($variable !== null && ($roots[$variable] ?? '') === Command::class
                && $read->name->toString() === 'actor' && $read->args === []) {
                return '$'.$variable.'->actor()';
            }

            return null;
        }

        $propertyNames = [];

        while (($read instanceof PropertyFetch || $read instanceof NullsafePropertyFetch)
            && $read->name instanceof Identifier) {
            $propertyNames[] = $read->name->toString();
            $read = $read->var;
        }

        $variable = self::variableOf($read);

        return $propertyNames !== [] && $variable !== null && isset($roots[$variable])
            ? '$'.$variable.'->'.implode('->', array_reverse($propertyNames))
            : null;
    }

    /**
     * @return list<array{rule: string, subject: string}>
     */
    private static function defaultsIn(StaticCall $call, string $method): array
    {
        $findings = [];

        foreach ($call->getArgs() as $argument) {
            $constant = $argument->value;

            if ($constant instanceof ClassConstFetch && $constant->name instanceof Identifier
                && str_contains(strtoupper($constant->name->toString()), 'DEFAULT')) {
                $findings[] = self::finding(
                    self::PASSED_DEFAULT,
                    $method,
                    self::callName($call).' '.$constant->name->toString(),
                );
            }
        }

        return $findings;
    }

    private static function callName(StaticCall $call): string
    {
        $class = $call->class instanceof Name ? ModelCallList::classOf($call, $call->class) : null;

        return class_basename($class ?? '').'::'.($call->name instanceof Identifier ? $call->name->toString() : '');
    }

    private static function variableOf(Node $node): string|null
    {
        return $node instanceof Variable && is_string($node->name) ? $node->name : null;
    }

    /**
     * @return array{rule: string, subject: string}
     */
    private static function finding(string $rule, string $method, string $subject): array
    {
        return ['rule' => $rule, 'subject' => $method.' '.$subject];
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase {};
    }
}
