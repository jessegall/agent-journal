<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The scopes of a model named with<Relation> for one of its own relationships, as Class::method: such a name reads like
 * Eloquent's with(), which loads, while a scope filters. RelationScopeNamesTest reads it.
 *
 * @extends CodeValidator<string>
 */
final readonly class RelationScopeNameScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'relation-scope-names-1';
    }

    /**
     * @param  ParsedFile  $file
     * @return list<string>
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $found = [
                ...$found,
                ...self::namedForRelationIn($class),
            ];
        }

        return $found;
    }

    /**
     * @param  Class_  $class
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

    /**
     * @param  Class_  $class
     * @param  ClassMethod  $method
     * @return bool
     */
    private static function isNamedForRelation(Class_ $class, ClassMethod $method): bool
    {
        $name = $method->name->toString();
        $relation = lcfirst(substr($name, 4));

        return self::isScope($method) && str_starts_with($name, 'with') && $relation !== '' && $class->getMethod($relation) !== null;
    }

    /**
     * @param  ClassMethod  $method
     * @return bool
     */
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
                    new FixtureCase('a scope named for a relationship is found and one named for a column is not', ['tests/Fixtures/RelationScopeNames'], ['Note::withLines']),
                    new FixtureCase('no model scope is named for its relationship', ['tests/Fixtures/RelationScopeNames'], ['Note::withLines']),
                ];
            }

            /**
             * The fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/RelationScopeNames';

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

                foreach (CodeValidatorRegistry::findingsInFolders(RelationScopeNameScan::class, $folders) as $findings) {
                    array_push($found, ...$findings);
                }

                sort($found);

                return $found;
            }
        };
    }
}
