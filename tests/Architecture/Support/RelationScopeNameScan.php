<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The scopes of a model named with<Relation> for one of its own relationships, as Class::method: such a name reads like
 * Eloquent's with(), which loads, while a scope filters. RelationScopeNamesTest reads it.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class RelationScopeNameScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'relation-scope-names-1';
    }

    /**
     * @return list<string>
     */
    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $found = [...$found, ...self::namedForRelationIn($class)];
        }

        return $found;
    }

    /**
     * @return list<string>
     */
    private static function namedForRelationIn(Class_ $class): array
    {
        $className = (string) $class->name?->toString();
        $found = [];

        foreach ($class->getMethods() as $method) {
            if (self::isNamedForRelation($class, $method)) {
                $found[] = "{$className}::{$method->name->toString()}";
            }
        }

        return $found;
    }

    private static function isNamedForRelation(Class_ $class, ClassMethod $method): bool
    {
        $name = $method->name->toString();
        $relation = lcfirst(substr($name, 4));

        return self::isScope($method) && str_starts_with($name, 'with') && $relation !== '' && $class->getMethod($relation) !== null;
    }

    private static function isScope(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'Scope') {
                    return true;
                }
            }
        }

        return false;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a scope named for a relationship is found and one named for a column is not', ['tests/Fixtures/RelationScopeNames'], ['Note::withLines']), new FixtureCase('no model scope is named for its relationship', ['tests/Fixtures/RelationScopeNames'], ['Note::withLines'])];
    }
}
