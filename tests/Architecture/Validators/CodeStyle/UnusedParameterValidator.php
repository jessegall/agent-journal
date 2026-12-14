<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use App\Engine\Reflection\Reflector;
use Override;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A method parameter its body never reads goes, with its arguments; a signature a parent, an interface or a
 * listener's event sets keeps it, as do an abstract class's defaults. Each fault is "line<TAB>Class::method $parameter".
 *
 * @extends CodeValidator<string>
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
        return 'unused-parameter:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $className = $class->namespacedName?->toString() ?? '';

            if ($class->isAbstract()) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                if ($method->stmts === null || self::isListenerHandle($method) || self::fillsAnInheritedSignature($file, $className, $method)) {
                    continue;
                }

                foreach ($method->params as $parameter) {
                    if (! self::isRead($method, $parameter)) {
                        $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';

                        $faults[] = "{$parameter->getStartLine()}\t{$class->name}::{$method->name} \${$name}";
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
    public function message(): string
    {
        return 'Remove each parameter its method never reads, and its argument from every call: php tools/refactor '
            .'remove-unused-parameters --apply';
    }

    /**
     * Whether the method is reached by its parameters' types: a listener's handle, or a state's on<Moment> hook.
     */
    private static function isListenerHandle(ClassMethod $method): bool
    {
        $name = $method->name->toString();
        $isHook = self::regexMatch('/^on[A-Z]/', $name) === 1;

        return $isHook || ($name === 'handle' && count($method->params) === 1);
    }

    /**
     * Whether the method's body reads the parameter, or the parameter is a promoted property.
     */
    private static function isRead(ClassMethod $method, Param $parameter): bool
    {
        $name = $parameter->var instanceof Variable ? $parameter->var->name : null;

        if ($parameter->flags !== 0 || ! is_string($name)) {
            return true;
        }

        $reads = NodeIndex::findInstanceOf($method->stmts ?? [], Variable::class);

        return array_filter($reads, static fn (Variable $read): bool => $read->name === $name) !== [];
    }

    /**
     * Whether a parent class or an interface of the class declares the method, so its signature is not the class's own.
     */
    private static function fillsAnInheritedSignature(ParsedFile $file, string $className, ClassMethod $method): bool
    {
        $methodName = $method->name->toString();

        return $file->reflectorOf($className)
            ->map(static fn (Reflector $class): bool => self::declaresAbove($class, $methodName))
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
                        [
                            'tests/Fixtures/UnusedParameters',
                        ],
                        [
                            "18\tShelfCounter::labelOf \$width",
                        ],
                    ),
                ];
            }
        };
    }
}
