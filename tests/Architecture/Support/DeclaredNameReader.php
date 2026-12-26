<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\EnumCase;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Trait_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The names the project's PHP code declares, read from its syntax trees: each type, member, parameter and local
 * variable, with whether it names an action, a question or an object (NameGrammar).
 */
final class DeclaredNameReader
{
    /**
     * The types of a form in which a find gives its records.
     */
    private const string FORMAT = '/(?:^|\\\\)(?:ResultFormat|LightRecords)$/';

    /**
     * The properties a vendor reads by name, though no type of it declares them.
     */
    private const array VENDOR_PROPERTIES = ['$withoutObjectCaching'];

    /**
     * The names one PHP file declares, and the parents of the classes in it that use each trait, which a trait's method
     * overrides once every file is read.
     *
     * @param  string  $path
     * @param  list<Node>  $tree  the file's tree as the tools read it
     * @return array{names: list<DeclaredName>, traitUserParents: array<string, list<string>>}
     */
    public static function factsIn(string $path, array $tree): array
    {
        $names = [];
        // The parents of the classes that use each trait: a trait's method overrides what those parents declare.
        $traitUserParents = [];

        foreach (new NodeFinder()->findInstanceOf($tree, ClassLike::class) as $type) {
            if ($type->name === null) {
                continue;
            }

            $typeName = $type->name->toString();
            $owner = $type->namespacedName?->toString() ?? $typeName;
            $parents = self::parentsOf($type);

            foreach (new NodeFinder()->findInstanceOf($type->stmts, Node\Stmt\TraitUse::class) as $use) {
                foreach ($use->traits as $trait) {
                    $traitUserParents[$trait->toString()] = [
                        ...$traitUserParents[$trait->toString()] ?? [],
                        ...$parents,
                    ];
                }
            }

            // A class in an action folder acts only when it has a method to call; one with none is the value it carries.
            $hasPublicMethod = array_any($type->getMethods(), fn ($method) => $method->isPublic() && $method->name->toString() !== '__construct');

            $isActionClass = preg_match(NameGrammar::ACTION_FOLDERS, $path) === 1 && ! str_ends_with($typeName, 'Test')
                && (! $type instanceof Class_ || ! $type->isAbstract()) && $hasPublicMethod;

            $typeRole = match (true) {
                $isActionClass => 'action',
                $type instanceof Class_ && array_any($parents, str_ends_with(?, 'Event')) => 'event',
                $type instanceof Class_ && array_any($parents, str_ends_with(?, 'AgentState')) => 'state',
                array_any($parents, static fn (string $parent): bool => preg_match(self::FORMAT, $parent) === 1) => 'format',
                default => 'thing',
            };

            $names[] = new DeclaredName(self::declarationTypeOf($type), $typeName, "{$path}:{$type->getStartLine()}", $typeRole, $owner);

            foreach ($type->stmts as $member) {
                foreach (self::membersOf($member) as [$declarationType, $name, $role]) {
                    // A method PHP names itself, such as __debugInfo, is named by PHP as a vendor's method is by its vendor.
                    $isVendorMethod = $declarationType === 'method'
                        && (self::overridesVendor(rtrim($name, '()'), $parents) || str_starts_with($name, '__'));

                    $isOverride = $isVendorMethod || in_array($name, self::VENDOR_PROPERTIES, true);

                    $names[] = new DeclaredName(
                        $declarationType,
                        "{$typeName}::{$name}",
                        "{$path}:{$member->getStartLine()}",
                        $isOverride ? 'override' : $role,
                        $owner,
                    );
                }
            }
        }

        array_push($names, ...self::localNamesOf($tree, $path));

        return [
            'names' => $names,
            'traitUserParents' => $traitUserParents,
        ];
    }

    /**
     * Every file's names, a trait's method marked as an override where a class using the trait has a vendor parent that
     * declares it.
     *
     * @param  list<array{names: list<DeclaredName>, traitUserParents: array<string, list<string>>}>  $facts
     * @return list<DeclaredName>
     */
    public static function withTraitOverrides(array $facts): array
    {
        $names = array_merge(...array_column($facts, 'names'));
        $traitUserParents = array_merge_recursive(...array_column($facts, 'traitUserParents'));

        return array_map(fn (DeclaredName $declared) => self::isTraitOverride($declared, $traitUserParents)
            ? new DeclaredName($declared->declarationType, $declared->name, $declared->location, 'override', $declared->owner)
            : $declared, $names);
    }

    /**
     * Whether a method is a model's query scope, which names the rows it narrows to (turnsApplyingSince), not a command.
     */
    private static function isQueryScope(ClassMethod $method): bool
    {
        return array_any($method->attrGroups, fn ($group) => array_any($group->attrs, fn ($attribute) => $attribute->name->getLast() === 'Scope'));
    }

    /**
     * Whether a trait's method keeps a name a vendor parent of a class using the trait declares.
     *
     * @param  DeclaredName  $declared
     * @param  array<string, list<string>>  $traitUserParents
     * @return bool
     */
    private static function isTraitOverride(DeclaredName $declared, array $traitUserParents): bool
    {
        return $declared->declarationType === 'method' && isset($traitUserParents[$declared->owner])
            && self::overridesVendor(rtrim(substr($declared->name, (int) strpos($declared->name, '::') + 2), '()'), $traitUserParents[$declared->owner]);
    }

    /**
     * Every parameter and local variable a file names, each as `$name`: a parameter of any function, method or closure,
     * and a variable that is not one of them, `$this` or a superglobal. A name counts once however often it is used.
     *
     * @param  array<Node>  $tree
     * @param  string  $path
     * @return list<DeclaredName>
     */
    private static function localNamesOf(array $tree, string $path): array
    {
        $finder = new NodeFinder();
        $parameters = [];

        $roles = [];

        foreach ($finder->findInstanceOf($tree, Node\Param::class) as $parameter) {
            if ($parameter->var instanceof Node\Expr\Variable && is_string($parameter->var->name)) {
                $parameters['$'.$parameter->var->name] ??= $parameter->getStartLine();

                $roles['$'.$parameter->var->name] ??= self::roleOfType($parameter->type, returns: false);
            }
        }

        $variables = [];

        $ignored = [
            'this',
            'GLOBALS',
            '_SERVER',
            '_GET',
            '_POST',
            '_FILES',
            '_COOKIE',
            '_SESSION',
            '_REQUEST',
            '_ENV',
            'argv',
            'argc',
        ];

        foreach ($finder->findInstanceOf($tree, Node\Expr\Variable::class) as $variable) {
            $name = $variable->name;

            if (! is_string($name) || in_array($name, $ignored, true) || isset($parameters['$'.$name])) {
                continue;
            }

            $variables['$'.$name] ??= $variable->getStartLine();
        }

        return [
            ...array_map(
                fn (string $name, int $line) => new DeclaredName('parameter', $name, "{$path}:{$line}", $roles[$name]),
                array_keys($parameters),
                $parameters,
            ),
            ...array_map(
                fn (string $name, int $line) => new DeclaredName('variable', $name, "{$path}:{$line}"),
                array_keys($variables),
                $variables,
            ),
        ];
    }

    /**
     * Whether a declared type makes a name a question (bool), an action (void or never) or leaves it an object.
     */
    private static function roleOfType(Node|null $type, bool $returns): string
    {
        $name = $type instanceof Node\Identifier ? $type->toLowerString() : '';

        return match (true) {
            $name === 'bool' => 'question',
            $returns && in_array($name, ['void', 'never'], true) => 'action',
            default => 'thing',
        };
    }

    /**
     * @param  ClassLike  $type
     * @return string
     */
    private static function declarationTypeOf(ClassLike $type): string
    {
        return match (true) {
            $type instanceof Interface_ => 'interface',
            $type instanceof Trait_ => 'trait',
            $type instanceof Enum_ => 'enum',
            $type instanceof Class_ => 'class',
            default => 'type',
        };
    }

    /**
     * @param  Node  $member
     * @return list<array{string, string, string}>
     */
    private static function membersOf(Node $member): array
    {
        return match (true) {
            $member instanceof ClassMethod => [
                [
                    'method',
                    $member->name->toString().'()',
                    self::isQueryScope($member) ? 'thing' : self::roleOfType($member->returnType, returns: true),
                ],
                ...self::promotedProperties($member),
            ],
            $member instanceof Property => array_map(
                fn ($property) => [
                    'property',
                    '$'.$property->name->toString(),
                    self::roleOfType($member->type, returns: false),
                ],
                array_values($member->props),
            ),
            $member instanceof ClassConst => array_map(fn ($constant) => [
                'constant',
                $constant->name->toString(),
                'thing',
            ], array_values($member->consts)),
            $member instanceof EnumCase => [['case', $member->name->toString(), 'thing']],
            default => [],
        };
    }

    /**
     * @param  ClassMethod  $method
     * @return list<array{string, string, string}>
     */
    private static function promotedProperties(ClassMethod $method): array
    {
        $properties = [];

        foreach ($method->params as $parameter) {
            if (
                PromotedParameterReader::isPromoted($parameter)
                && $parameter->var instanceof Node\Expr\Variable
                && is_string($parameter->var->name)
            ) {
                $properties[] = [
                    'property',
                    '$'.$parameter->var->name,
                    self::roleOfType($parameter->type, returns: false),
                ];
            }
        }

        return $properties;
    }

    /**
     * The types a type extends or implements, by their full names.
     *
     * @param  ClassLike  $type
     * @return list<string>
     */
    private static function parentsOf(ClassLike $type): array
    {
        $parents = match (true) {
            $type instanceof Class_ => [...($type->extends === null ? [] : [$type->extends]), ...$type->implements],
            $type instanceof Interface_ => $type->extends,
            $type instanceof Enum_ => $type->implements,
            default => [],
        };

        return array_values(array_map(fn (Node\Name $name) => $name->toString(), $parents));
    }

    /**
     * Whether a method keeps the name a vendor type gives it (a cast's get, an iterator's getIterator), which the project
     * cannot rename: one of the parents, or a type above it, is a vendor's and has it.
     *
     * @param  string  $method
     * @param  list<string>  $parents
     * @return bool
     */
    private static function overridesVendor(string $method, array $parents): bool
    {
        $known = array_filter($parents, ParsedFile::isLoadable(...));

        foreach ($known as $parent) {
            if (array_any(ParsedFile::reflectionOf($parent)->typeNames(), self::isVendorTypeWith(?, $method))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the type is one of a vendor and has the method.
     *
     * @param  class-string  $type
     * @param  string  $method
     * @return bool
     */
    private static function isVendorTypeWith(string $type, string $method): bool
    {
        return preg_match('/^(App|Domain|Tests|Database)\\\\/', $type) !== 1 && ParsedFile::reflectionOf($type)->hasMethod($method);
    }
}
