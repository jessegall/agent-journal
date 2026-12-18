<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\CallTargetReader;
use Tests\Architecture\Support\ProjectNameReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\NoneArgumentDropper;

/**
 * A call that ends with new None() for a parameter that defaults to new None(), so the argument says nothing the
 * method does not already do. Each finding is "path:line<TAB>Class::method", once per call.
 *
 * @phpstan-type DefaultFact array{type: 'default', target: string, position: int}
 * @phpstan-type CallFact array{type: 'call', target: string, nones: list<int>, path: string, line: int}
 *
 * @extends CodeValidator<DefaultFact|CallFact>
 */
final readonly class NoneArgumentValidator extends CodeValidator
{
    /**
     * The None classes an argument or a default may make.
     */
    private const array NONE_CLASSES = [
        'App\Engine\Options\None',
        'PhpOption\None',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'none-arguments:1';
    }

    /**
     * The code and its tests, since a test that passes None is a call too.
     */
    #[Override]
    public function paths(): array
    {
        return self::codeWithTests();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = ProjectNameReader::projectPath($file->path, base_path());
        $facts = [];

        foreach (self::defaultsIn($file->statements) as $target => $positions) {
            foreach ($positions as $position) {
                $facts[] = [
                    'type' => 'default',
                    'target' => $target,
                    'position' => $position,
                ];
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            foreach (CallTargetReader::callsIn($class) as [$target, $call]) {
                $nones = self::trailingNonesOf($call);

                if ($nones !== []) {
                    $facts[] = [
                        'type' => 'call',
                        'target' => $target,
                        'nones' => $nones,
                        'path' => $path,
                        'line' => $call->getStartLine(),
                    ];
                }
            }
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $defaults = [];
        $calls = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            if ($fact['type'] === 'default') {
                $defaults[$fact['target']][] = $fact['position'];
            } else {
                $calls[] = $fact;
            }
        }

        $findings = [];

        foreach ($calls as $call) {
            if (self::droppedCount($call['nones'], $defaults[$call['target']] ?? []) > 0) {
                $findings[] = "{$call['path']}:{$call['line']}\t{$call['target']}";
            }
        }

        sort($findings);

        return array_values(array_unique($findings));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Leave out a new None() the parameter already defaults to: $lamp->dim(2) in place of $lamp->dim(2, new '
            .'None()). Fix them all with php tools/refactor none-arguments --apply.';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new NoneArgumentDropper();
    }

    /**
     * The places of the parameters that default to new None(), by the method they belong to.
     *
     * @param  array<Node>  $statements
     * @return array<string, list<int>>
     */
    public static function defaultsIn(array $statements): array
    {
        $defaults = [];

        foreach (NodeIndex::findInstanceOf($statements, ClassLike::class) as $class) {
            $className = $class->namespacedName?->toString() ?? '';

            foreach ($class->getMethods() as $method) {
                foreach (array_values($method->params) as $position => $parameter) {
                    if (self::defaultsToNone($parameter)) {
                        $defaults[CallTargetReader::targetOf($className, $method->name->toString())][] = $position;
                    }
                }
            }
        }

        return $defaults;
    }

    /**
     * The places of the call's last arguments that make a None, from the last one back; none for a call with named or
     * spread arguments, which this rule leaves alone.
     *
     * @param  New_|StaticCall|MethodCall  $call
     * @return list<int>
     */
    public static function trailingNonesOf(New_|StaticCall|MethodCall $call): array
    {
        if ($call->isPartialFunctionApplication()) {
            return [];
        }

        $arguments = $call->getArgs();
        $nones = [];

        if (array_any($arguments, static fn (Arg $argument): bool => $argument->name !== null || $argument->unpack)) {
            return [];
        }

        for ($position = count($arguments) - 1; $position >= 0 && self::makesNone($arguments[$position]); $position--) {
            $nones[] = $position;
        }

        return $nones;
    }

    /**
     * How many of the call's last None arguments stand for a parameter that defaults to new None(), counted from the
     * last one back until one does not.
     *
     * @param  list<int>  $nones
     * @param  list<int>  $defaults
     * @return int
     */
    public static function droppedCount(array $nones, array $defaults): int
    {
        $count = 0;

        foreach ($nones as $position) {
            if (! in_array($position, $defaults, true)) {
                break;
            }

            $count++;
        }

        return $count;
    }

    /**
     * Whether the argument makes a None: new None() or None::create().
     */
    private static function makesNone(Arg $argument): bool
    {
        $value = $argument->value;

        if ($value instanceof New_ && $value->class instanceof Name) {
            return self::isNoneClass($value->class);
        }

        $isCreate = $value instanceof StaticCall && $value->name instanceof Identifier && $value->name->toLowerString() === 'create';

        return $isCreate && $value->class instanceof Name && self::isNoneClass($value->class);
    }

    /**
     * Whether the parameter defaults to new None().
     */
    private static function defaultsToNone(Param $parameter): bool
    {
        $default = $parameter->default;

        return $default instanceof New_ && $default->class instanceof Name && self::isNoneClass($default->class);
    }

    /**
     * Whether the name stands for a None class.
     */
    private static function isNoneClass(Name $name): bool
    {
        return in_array($name->getAttribute('resolvedName', $name)->toString(), self::NONE_CLASSES, true);
    }

    // ----------[ Tests ]----------

    /**
     * A None argument for a parameter that defaults to it is found; one before a given value, or for a parameter
     * without the default, is not.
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
                        'a last new None() for a parameter that defaults to it is found; one before a value, or without the default, is not',
                        [
                            'tests/Fixtures/NoneArguments/Lamp.php',
                        ],
                        [
                            "tests/Fixtures/NoneArguments/Lamp.php:31\tTests\\Fixtures\\NoneArguments\\Lamp::dim",
                            "tests/Fixtures/NoneArguments/Lamp.php:32\tTests\\Fixtures\\NoneArguments\\Lamp::dim",
                        ],
                    ),
                ];
            }
        };
    }
}
