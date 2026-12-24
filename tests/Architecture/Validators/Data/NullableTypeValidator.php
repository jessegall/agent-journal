<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use App\Engine\Data\CommandData;
use App\Engine\Domains\Contracts\DomainApi;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\UnionType;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A parameter, a property or a result of our own that may be null: a value that may be missing is an Option. A method
 * that overrides another keeps the signature it is given. Each fault is "line<TAB>what may be null".
 *
 * @extends CodeValidator<string>
 */
final readonly class NullableTypeValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'nullable-type:4';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (self::declarationsIn($file->statements) as $declaration) {
            $faults[] = $declaration->getStartLine()."\t".self::nameOf($declaration).' may be null';
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A value that may be missing is an Option, empty by default with new None(); wrap what a vendor gives with '
            .'Option::fromValue() where it comes in, and leave a value worked out once unset until it is read. Run '
            .'php tools/refactor null-options --apply, which lists what it leaves for a hand fix';
    }

    /**
     * Whether the file is code of the app or of a domain, or a fixture of the rule and its tool.
     */
    public static function isJudged(string $path, string $root): bool
    {
        $inside = Str::after($path, "{$root}/");

        return Str::is(['app/*', 'domain/*/src/*'], $inside) || str_contains($path, '/tests/Fixtures/');
    }

    /**
     * The parameters, properties and functions of our own whose type allows null.
     *
     * @param  array<Node>  $statements
     * @param  bool  $takesOverrides  whether those of a method that fills in a signature count too
     * @return list<Param|Property|FunctionLike>
     */
    public static function declarationsIn(array $statements, bool $takesOverrides = false): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($statements, Property::class) as $property) {
            if (self::allowsNull($property->type)) {
                $found[] = $property;
            }
        }

        foreach (NodeIndex::findInstanceOf($statements, FunctionLike::class) as $function) {
            if (! $takesOverrides && $function instanceof ClassMethod && self::isOverride($function)) {
                continue;
            }

            if (self::allowsNull($function->getReturnType())) {
                $found[] = $function;
            }

            foreach ($function->getParams() as $parameter) {
                if (self::allowsNull($parameter->type) && ! self::isOptionalApiArgument($parameter, $function)) {
                    $found[] = $parameter;
                }
            }
        }

        return $found;
    }

    /**
     * Whether the type is written with null in it.
     */
    private static function allowsNull(Identifier|Name|ComplexType|null $type = null): bool
    {
        if ($type instanceof NullableType) {
            return true;
        }

        return $type instanceof UnionType && array_any($type->types, self::isNull(...));
    }

    /**
     * Whether the parameter is an argument that may be left out of a domain API, or of the new(...) of a command's Data
     * that an API hands it to: both take the plain value, null or an Option.
     */
    private static function isOptionalApiArgument(Param $parameter, FunctionLike $function): bool
    {
        $class = $function->getAttribute('parent');
        $taken = $parameter->type instanceof UnionType ? $parameter->type->types : [];
        $name = $class instanceof ClassLike ? (string) $class->namespacedName : '';

        $isOfApi = ParsedFile::extendsType($name, DomainApi::class);
        $isOfCommandData = self::isNew($function) && ParsedFile::extendsType($name, CommandData::class);

        return self::isAnyNamed($taken, 'Option') && ($isOfApi || $isOfCommandData);
    }

    /**
     * Whether the function is a method called new.
     */
    private static function isNew(FunctionLike $function): bool
    {
        return $function instanceof ClassMethod && $function->name->toString() === 'new';
    }

    /**
     * Whether one of the types is the class or interface with the short name.
     *
     * @param  array<Node>  $types
     * @param  string  $name
     * @return bool
     */
    private static function isAnyNamed(array $types, string $name): bool
    {
        return array_any($types, static fn (Node $type): bool => $type instanceof Name && $type->getLast() === $name);
    }

    /**
     * Whether the type is null itself.
     */
    private static function isNull(Node $type): bool
    {
        return $type instanceof Identifier && $type->toLowerString() === 'null';
    }

    /**
     * Whether the method fills in a signature another class gave.
     */
    private static function isOverride(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === class_basename(Override::class)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * What the declaration is called in a fault.
     */
    private static function nameOf(Param|Property|FunctionLike $declaration): string
    {
        return match (true) {
            $declaration instanceof Param => 'parameter $'.self::variableNameOf($declaration),
            $declaration instanceof Property => "property \${$declaration->props[0]->name->toString()}",
            $declaration instanceof ClassMethod => "the result of {$declaration->name->toString()}()",
            $declaration instanceof Closure, $declaration instanceof ArrowFunction => 'the result of a closure',
            default => 'the result of a function',
        };
    }

    /**
     * The parameter's name, without its $.
     */
    private static function variableNameOf(Param $parameter): string
    {
        /**
         * @var Variable $variable
         */
        $variable = $parameter->var;
        /**
         * @var string $name
         */
        $name = $variable->name;

        return $name;
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say.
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
                        'what may be null is found; an Option, an overriding method and an optional argument of an API or of a command\'s new(...) are not',
                        ['tests/Fixtures/NullableTypes'],
                        [
                            "18\tproperty \$colour may be null",
                            "28\tthe result of nameOf() may be null",
                            "28\tparameter \$number may be null",
                            "28\tparameter \$room may be null",
                        ],
                    ),
                ];
            }
        };
    }
}
