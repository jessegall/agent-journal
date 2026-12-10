<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The scopes of a model named with<Relation> for one of its own relationships, as Class::method: such a name reads like
 * Eloquent's with(), which loads, while a scope filters. RelationScopeNamesTest reads it.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class RelationScopeNameScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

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

    // ----------[ Tests ]----------

    /**
     * No model scope is named with<Relation> for one of the model's relationships: a scope that filters by
     * it is having<Relation>, and loading it is #[Load] or with().
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a scope named for a relationship is found and one named for a column is not', ['tests/Deprecated/Fixtures/RelationScopeNames'], ['Note::withLines']), new FixtureCase('no model scope is named for its relationship', ['tests/Deprecated/Fixtures/RelationScopeNames'], ['Note::withLines'])];
            }

            private const string FIXTURES = 'tests/Deprecated/Fixtures/RelationScopeNames';

            public function test_a_scope_named_for_a_relationship_is_found_and_one_named_for_a_column_is_not(): void
            {
                $this->assertSame(['Note::withLines'], self::findingsIn([base_path(self::FIXTURES)]));
            }

            public function test_no_model_scope_is_named_for_its_relationship(): void
            {
                $found = self::findingsIn([app_path(), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($found, 'Name a filter having<Relation>, and load the relationship with #[Load] or with():');
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function findingsIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(RelationScopeNameScan::class, $folders) as $findings) {
                    array_push($found, ...$findings);
                }

                sort($found);

                return $found;
            }
        };
    }
}
