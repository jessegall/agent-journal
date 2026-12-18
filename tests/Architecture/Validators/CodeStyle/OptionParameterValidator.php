<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use App\Engine\Attributes\Generated;
use Closure;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * An Option parameter that stands before a parameter that is no Option, or one of the Options at the end that has no
 * default of new None(), so a caller that has nothing to give leaves it out. A Data a method takes last keeps its
 * place, with the Options just before it and no default. A method that fills in a signature of another class, and a
 * constructor of a value built from arrays, keep their order. Each fault is "line<TAB>Class::method
 * $parameter fault".
 *
 * @extends CodeValidator<string>
 */
final readonly class OptionParameterValidator extends CodeValidator
{
    /**
     * The Option classes a parameter may be typed with, the engine's and the library's.
     */
    private const array OPTION_CLASSES = [
        'App\Engine\Options\Option',
        'PhpOption\Option',
    ];

    /**
     * The None classes a default may make.
     */
    private const array NONE_CLASSES = [
        'App\Engine\Options\None',
    ];

    /**
     * The base classes whose constructor order is the order of their values on the wire.
     */
    private const array BUILT_FROM_ARRAYS = [
        'Spatie\LaravelData\Data',
        'Spatie\LaravelData\Dto',
        'Spatie\LaravelData\Resource',
        'App\Engine\Data\JournalData',
        'App\Engine\Data\JournalDto',
        'App\Engine\Data\JournalResource',
    ];

    /**
     * The attribute of a method that fills in a signature of another class.
     */
    private const string OVERRIDE = 'Override';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'option-parameters:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (self::misplacedIn($file->statements, self::extendsValueClass(...)) as [$class, $method, $parameter, $fault]) {
            $faults[] = "{$parameter->getStartLine()}\t{$class}::{$method->name} \${$this->nameOf($parameter)} {$fault}";
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'An Option parameter stands after every other parameter and defaults to new None(), so a caller with '
            .'nothing to give leaves it out: function find(string $id, Option $after = new None()).';
    }

    /**
     * Each Option parameter out of its place, with its class, method and what is wrong with it.
     *
     * @param  array<Node>  $statements
     * @param  Closure(string): bool  $isValueClass  whether a class is a value built from arrays, such as a Data
     * @return list<array{string, ClassMethod, Param, string}>
     */
    public static function misplacedIn(array $statements, Closure $isValueClass): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($statements, ClassLike::class) as $class) {
            $className = $class->namespacedName?->toString();

            if ($className === null || self::isGenerated($class) || self::isBuiltFromArrays($class)) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                if (! self::fillsInSignature($method)) {
                    array_push($found, ...self::misplacedOf($className, $method, $isValueClass));
                }
            }
        }

        return $found;
    }

    /**
     * Whether the parameter is typed with an Option.
     */
    public static function isOption(Param $parameter): bool
    {
        return $parameter->type instanceof Name && in_array(self::resolvedOf($parameter->type), self::OPTION_CLASSES, true);
    }

    /**
     * Each Option parameter of the method out of its place: before a parameter that is no Option, or at the end
     * without a default of new None().
     *
     * @param  string  $className
     * @param  ClassMethod  $method
     * @param  Closure  $isValueClass
     * @return list<array{string, ClassMethod, Param, string}>
     */
    private static function misplacedOf(string $className, ClassMethod $method, Closure $isValueClass): array
    {
        $parameters = array_values($method->params);
        $endsWithData = self::isValue(end($parameters), $isValueClass);
        $checked = $endsWithData ? array_slice($parameters, 0, -1) : $parameters;
        $lastPlain = -1;
        $found = [];

        foreach ($checked as $position => $parameter) {
            if (! self::isOption($parameter) && ! $parameter->variadic) {
                $lastPlain = $position;
            }
        }

        foreach ($checked as $position => $parameter) {
            if (! self::isOption($parameter)) {
                continue;
            }

            if ($position < $lastPlain) {
                $found[] = [
                    $className,
                    $method,
                    $parameter,
                    'stands before a parameter that is no Option',
                ];
            } elseif (! $endsWithData && ! self::defaultsToNone($parameter)) {
                $found[] = [
                    $className,
                    $method,
                    $parameter,
                    'has no default of new None()',
                ];
            }
        }

        return $found;
    }

    /**
     * Whether the parameter takes a value class, the Data a model's constructor and changes take last.
     *
     * @param  Param|false  $parameter
     * @param  Closure(string): bool  $isValueClass
     * @return bool
     */
    public static function isValue(Param|false $parameter, Closure $isValueClass): bool
    {
        $type = $parameter === false ? null : $parameter->type;

        return $type instanceof Name && $isValueClass(self::resolvedOf($type));
    }

    /**
     * Whether the class extends one of the bases of a value built from arrays, read by reflection.
     */
    private static function extendsValueClass(string $class): bool
    {
        return array_any(self::BUILT_FROM_ARRAYS, ParsedFile::extendsType($class, ?));
    }

    /**
     * The bases of a value built from arrays.
     *
     * @return list<string>
     */
    public static function valueBases(): array
    {
        return self::BUILT_FROM_ARRAYS;
    }

    /**
     * Whether the parameter defaults to new None().
     */
    private static function defaultsToNone(Param $parameter): bool
    {
        $default = $parameter->default;

        return $default instanceof New_ && $default->class instanceof Name
            && in_array(self::resolvedOf($default->class), self::NONE_CLASSES, true);
    }

    /**
     * Whether the method fills in a signature of another class, which decides its order.
     */
    private static function fillsInSignature(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (self::resolvedOf($attribute->name) === self::OVERRIDE) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether a tool writes the class, whose signatures the tool decides.
     */
    private static function isGenerated(ClassLike $class): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (self::resolvedOf($attribute->name) === Generated::class) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether the class is a value built from arrays, whose constructor order is its order on the wire.
     */
    private static function isBuiltFromArrays(ClassLike $class): bool
    {
        $extends = $class instanceof Node\Stmt\Class_ ? $class->extends : null;

        return $extends !== null && in_array(self::resolvedOf($extends), self::BUILT_FROM_ARRAYS, true);
    }

    /**
     * The parameter's name without its dollar sign.
     */
    private function nameOf(Param $parameter): string
    {
        $variable = $parameter->var;

        if ($variable instanceof Node\Expr\Variable && is_string($variable->name)) {
            return $variable->name;
        }

        return '';
    }

    /**
     * The full name the name stands for in its file.
     */
    private static function resolvedOf(Name $name): string
    {
        return $name->getAttribute('resolvedName', $name)->toString();
    }

    // ----------[ Tests ]----------

    /**
     * Options before other parameters and Options without a default are found; the right order is not.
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
                        'an Option before another parameter or without its default is found; a method in order, an override and a Data are not',
                        [
                            'tests/Fixtures/OptionParameters/Lamp.php',
                        ],
                        [
                            "18\tTests\\Fixtures\\OptionParameters\\Lamp::light \$shade stands before a parameter that is no Option",
                            "26\tTests\\Fixtures\\OptionParameters\\Lamp::dim \$shade has no default of new None()",
                        ],
                    ),
                ];
            }
        };
    }
}
