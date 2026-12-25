<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use App\Engine\Reflection\Reflector;
use Override;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Interface_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\CallableMethodReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A parameter its method never reads, or that no implementation of an abstract or interface method reads; a signature
 * a parent, an interface or a listener's event sets keeps it. Each fault is "line<TAB>Class::method $parameter".
 *
 * @extends CodeValidator<list<mixed>>
 */
final readonly class UnusedParameterValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'unused-parameter:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $type) {
            array_push($faults, ...self::familyFactsOf($file, $type));
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $className = $class->namespacedName?->toString() ?? '';

            if ($class->isAbstract()) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                $isPassed = in_array($method->name->toString(), CallableMethodReader::passedMethodsOf(NodeIndex::findInstanceOf($file->statements, CallLike::class)), true);

                if ($isPassed || $method->stmts === null || self::isFilledByFramework($method) || self::fillsAnInheritedSignature($file, $className, $method)) {
                    continue;
                }

                foreach ($method->params as $parameter) {
                    if (! self::isRead($method, $parameter)) {
                        $faults[] = [
                            'fault',
                            "{$parameter->getStartLine()}\t{$class->name}::{$method->name} \$".self::nameOf($parameter),
                        ];
                    }
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $declarations = [];
        $implementations = [];
        $faults = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            match ($fact[0]) {
                'fault' => $faults[] = $fact[1],
                'declaration' => $declarations[] = $fact,
                default => $implementations[$fact[2]][] = $fact,
            };
        }

        foreach ($declarations as [, $line, $type, $method, $names]) {
            $sameNamed = $implementations[$method] ?? [];

            array_push($faults, ...self::familyFaultsOf($line, $type, $method, $names, $sameNamed));
        }

        return $faults;
    }

    /**
     * The facts of one type for the family check: each abstract or interface method it declares with its parameters,
     * and each method with a body it declares, with the types it stands below and which parameters it reads.
     *
     * @param  ParsedFile  $file
     * @param  ClassLike  $type
     * @return list<list<mixed>>
     */
    private static function familyFactsOf(ParsedFile $file, ClassLike $type): array
    {
        $name = $type->namespacedName?->toString() ?? '';
        $isContract = $type instanceof Interface_ || ($type instanceof Class_ && $type->isAbstract());
        $facts = [];

        foreach ($type->getMethods() as $method) {
            $methodName = $method->name->toString();

            if ($method->stmts === null && $isContract && ! self::fillsAnInheritedSignature($file, $name, $method)) {
                $facts[] = [
                    'declaration',
                    $method->getStartLine(),
                    $name,
                    $methodName,
                    array_map(self::nameOf(...), $method->params),
                ];
            }

            if ($method->stmts !== null && $type instanceof Class_) {
                $above = $file->reflectorOf($name)->map(
                    static fn (Reflector $class): array => $class->typeNames(),
                )->getOrElse([]);

                $facts[] = [
                    'implementation',
                    $above,
                    $methodName,
                    array_map(self::isRead($method, ?), $method->params),
                ];
            }
        }

        return $facts;
    }

    /**
     * The parameters of an abstract or interface method that none of its implementations reads, when it has any.
     *
     * @param  int  $line
     * @param  string  $type
     * @param  string  $method
     * @param  list<string>  $names
     * @param  list<list<mixed>>  $implementations  the methods of that name with a body
     * @return list<string>
     */
    private static function familyFaultsOf(
        int $line,
        string $type,
        string $method,
        array $names,
        array $implementations,
    ): array {
        $reads = [];

        foreach ($implementations as [, $above, , $read]) {
            if (in_array($type, $above, true)) {
                $reads[] = $read;
            }
        }

        $faults = [];
        $short = substr((string) strrchr('\\'.$type, '\\'), 1);

        foreach ($reads === [] ? [] : $names as $index => $name) {
            $isUnread = array_all($reads, static fn (array $read): bool => ! ($read[$index] ?? true));

            if ($isUnread) {
                $faults[] = "{$line}\t{$short}::{$method} \${$name}";
            }
        }

        return $faults;
    }

    /**
     * The name of the parameter's variable.
     */
    private static function nameOf(Param $parameter): string
    {
        if ($parameter->var instanceof Variable && is_string($parameter->var->name)) {
            return $parameter->var->name;
        }

        return '';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Remove each parameter its method never reads, and its argument from every call: php tools/refactor '
            .'remove-unused-parameters --apply';
    }

    /**
     * Whether the framework fills the parameters by their types or places: a listener's handle, a state's on<Moment> hook
     * or the action of a controller.
     */
    public static function isFilledByFramework(ClassMethod $method): bool
    {
        $name = $method->name->toString();
        $isHook = self::regexMatch('/^on[A-Z]/', $name) === 1;

        return $isHook || $name === '__invoke' || ($name === 'handle' && count($method->params) === 1);
    }

    /**
     * Whether the method's body reads the parameter, or the parameter is a promoted property.
     */
    public static function isRead(ClassMethod $method, Param $parameter): bool
    {
        $name = $parameter->var instanceof Variable ? $parameter->var->name : null;

        if ($parameter->flags !== 0 || ! is_string($name)) {
            return true;
        }

        $reads = NodeIndex::findInstanceOf($method->stmts ?? [], Variable::class);

        if (self::readsEveryVariable($method)) {
            return true;
        }

        return array_filter($reads, static fn (Variable $read): bool => $read->name === $name) !== [];
    }

    /**
     * Whether the method hands on all its variables at once with get_defined_vars().
     */
    private static function readsEveryVariable(ClassMethod $method): bool
    {
        $findInstance = NodeIndex::findInstanceOf($method->stmts ?? [], FuncCall::class);

        return array_any(
            $findInstance,
            static fn (FuncCall $call): bool => $call->name instanceof Name && $call->name->getLast() === 'get_defined_vars',
        );
    }

    /**
     * Whether a parent class or an interface of the class declares the method, so its signature is not the class's own.
     */
    private static function fillsAnInheritedSignature(ParsedFile $file, string $className, ClassMethod $method): bool
    {
        $methodName = $method->name->toString();

        return $file->reflectorOf($className)
            ->map(self::declaresAbove(?, $methodName))
            ->getOrElse(false);
    }

    /**
     * Whether the class's parent or one of its interfaces has the method.
     *
     * @param  Reflector<object>  $class
     * @param  string  $methodName
     * @return bool
     */
    private static function declaresAbove(Reflector $class, string $methodName): bool
    {
        $above = [
            ...$class->parent()->map(static fn (Reflector $parent): array => [$parent])->getOrElse([]),
            ...$class->interfaces(),
        ];

        return array_filter($above, static fn (Reflector $type): bool => $type->hasMethod($methodName)) !== [];
    }

    // ----------[ Tests ]----------

    /**
     * A parameter a method never reads is found, and one that fills an interface's signature is not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a parameter a method never reads is found, and a promoted one or one an interface asks for is not',
                        ['tests/Fixtures/UnusedParameters'],
                        ["18\tShelfCounter::labelOf \$width", "12\tShelfLabel::labelOf \$width"],
                    ),
                ];
            }
        };
    }
}
