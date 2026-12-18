<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Engine\Domains\DomainFolder;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\ModelRelationWriter;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\FailureSkipper;
use Tools\Refactoring\PHP\Support\ModelRelationReader;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Gives each model the inverse of every relation that points at it: a belongsTo gets its hasMany, a hasMany or hasOne
 * its belongsTo, a belongsToMany its belongsToMany over the same pivot. An inverse is written only where its model may
 * name the other: inside one domain, or from a domain model to a core one. A model that already has it is left.
 */
final class InverseRelationWriter extends RefactorTool implements FailureSkipper
{
    /**
     * The relations.
     */
    private const string RELATIONS = 'Illuminate\\Database\\Eloquent\\Relations\\';

    /**
     * The inverse of each relation kind this tool writes.
     */
    private const array INVERSE_OF = [
        'belongsTo' => 'hasMany',
        'hasMany' => 'belongsTo',
        'hasOne' => 'belongsTo',
        'belongsToMany' => 'belongsToMany',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeInverses(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function writeInverses(CodebaseTree $tree): void
    {
        $relations = [];

        foreach ($tree->files('\\Models') as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                if ($class->name !== null && ! $class->isAbstract()) {
                    array_push($relations, ...self::relationsOf($class));
                }
            }
        }

        $missing = $this->inversesByModel($tree, $relations);
        $methods = array_map(self::methodsOf(...), $missing);
        $imports = array_map(self::importsOf(...), $missing);

        (new ModelRelationWriter($methods, $imports, []))($tree);
    }

    /**
     * The relations the class declares, as [owner class, method, kind, related class, arguments as written].
     *
     * @param  Class_  $class
     * @return list<array{string, string, string, string, array<int, string>}>
     */
    private static function relationsOf(Class_ $class): array
    {
        foreach (Option::fromValue($class->namespacedName) as $name) {
            $owner = $name->toString();

            return array_map(static fn (array $relation): array => [
                $owner,
                ...$relation,
            ], ModelRelationReader::of($class));
        }

        return [];
    }

    /**
     * The inverse each related model lacks, by the file of that model: [method name, method text].
     *
     * @param  CodebaseTree  $tree
     * @param  list<array{string, string, string, string, array<int, string>}>  $relations
     * @return array<string, list<array{string, string, string, string}>>
     */
    private function inversesByModel(CodebaseTree $tree, array $relations): array
    {
        $relatedPairs = [];

        foreach ($relations as [$owner, , , $related]) {
            $relatedPairs["{$owner}|{$related}"] = true;
        }

        $missing = [];

        foreach ($relations as [$owner, $method, $type, $related, $arguments]) {
            $declaration = $tree->classDeclaration($related);
            $file = $tree->declaringFileOf($related);
            $name = self::inverseNameOf($type, $owner, $method, $related, $arguments);

            if ($declaration === null || $file === null || isset($relatedPairs["{$related}|{$owner}"])) {
                continue;
            }

            if (! self::canName($related, $owner)) {
                fwrite(STDERR, "{$related} may not name {$owner}: no inverse of {$owner}::{$method}\n");

                continue;
            }

            if ($declaration->getMethod($name) !== null) {
                fwrite(STDERR, "{$related}::{$name} exists already: no inverse of {$owner}::{$method}\n");

                continue;
            }

            $relatedPairs["{$related}|{$owner}"] = true;

            $missing[$file->path][] = [
                $name,
                self::inverseText($type, $owner, $method, $name, $arguments),
                ucfirst(self::INVERSE_OF[$type]),
                $owner,
            ];
        }

        return $missing;
    }

    /**
     * Whether a class may name another: core names core, a domain names itself and core, never core a domain.
     */
    private static function canName(string $namer, string $named): bool
    {
        $namerDomain = self::domainOf($namer);
        $namedDomain = self::domainOf($named);

        return $namedDomain->isEmpty() || $namedDomain->isSameAs($namerDomain);
    }

    /**
     * The domain the class belongs to; none for a class of core.
     *
     * @param  string  $class
     * @return Option<string>
     */
    private static function domainOf(string $class): Option
    {
        if (str_starts_with($class, 'Domain\\')) {
            return Option::fromValue(DomainFolder::nameOf($class));
        }

        return new None();
    }

    /**
     * The inverse's name: the other model's name, plural for a many; when a belongsTo is named for its role rather
     * than its model (a user's defaultInbox), the role comes first (an inbox's defaultInboxUsers).
     *
     * @param  string  $type
     * @param  string  $owner
     * @param  string  $method
     * @param  string  $related
     * @param  array<int, string>  $keys  the relation's string arguments after its model, by their place
     * @return string
     */
    private static function inverseNameOf(string $type, string $owner, string $method, string $related, array $keys): string
    {
        $short = Str::camel(ClassNameText::shortName($owner));
        $name = self::INVERSE_OF[$type] === 'belongsTo' ? $short : Str::plural($short);

        $plainNames = [
            Str::camel(ClassNameText::shortName($related)),
            Str::plural(Str::camel(ClassNameText::shortName($related))),
        ];

        // Only a belongsTo names a role of the record it points at; a hasMany names its children, so its inverse is the
        // owner's plain name.
        // A relation named by the end of its model's name (a run of a ScriptTestRun) is not a role either.
        $isShortName = str_ends_with(ClassNameText::shortName($related), ucfirst($method));
        $isRole = $type === 'belongsTo' && ! in_array($method, $plainNames, true) && ! $isShortName;

        // A key that names the role the other model plays (dependent_task_id) names the belongsTo after it.
        $model = Str::snake($short);
        $roleKey = Option::fromArraysValue($keys, 0)->map(self::keyNameOf(...))->filter(self::isRoleOf(?, $model));
        $keyed = $type === 'belongsTo' ? $name : $roleKey->map(Str::camel(...))->getOrElse($name);

        if ($isRole) {
            return $method.ucfirst($name);
        }

        return $keyed;
    }

    /**
     * The key a foreign key column names: the column without its _id.
     */
    private static function keyNameOf(string $key): string
    {
        return Str::beforeLast($key, '_id');
    }

    /**
     * Whether the key names a role the model of that snake name plays, such as dependent_task for a task.
     */
    private static function isRoleOf(string $keyName, string $model): bool
    {
        return $keyName !== $model && str_ends_with($keyName, $model);
    }

    /**
     * The string arguments at the places, in that order, leaving out a place that holds none or an empty one.
     *
     * @param  array<int, string>  $arguments
     * @param  list<int>  $positions
     * @return list<string>
     */
    private static function keysAt(array $arguments, array $positions): array
    {
        $keys = [];

        foreach ($positions as $position) {
            foreach (Option::fromArraysValue($arguments, $position) as $key) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    /**
     * The inverse relation's method, written as a model writes its relations.
     *
     * @param  string  $type
     * @param  string  $owner
     * @param  string  $method
     * @param  string  $name
     * @param  array<int, string>  $arguments  the relation's string arguments after its model, by their place
     * @return string
     */
    private static function inverseText(string $type, string $owner, string $method, string $name, array $arguments): string
    {
        $inverse = self::INVERSE_OF[$type];
        $short = ClassNameText::shortName($owner);
        $inverseType = ucfirst($inverse);

        $keys = match ($type) {
            'belongsToMany' => self::keysAt($arguments, [0, 2, 1]),
            // A belongsTo that names no key reads its method's name with _id; its inverse names that key, as the other
            // model may name its foreign key differently.
            'belongsTo' => [
                Option::fromArraysValue($arguments, 0)->getOrElse(Str::snake($method).'_id'),
                ...self::keysAt($arguments, [1]),
            ],
            default => self::keysAt($arguments, [0, 1]),
        };

        $quoted = array_map(static fn (string $key): string => "'{$key}'", $keys);
        $call = implode(', ', ["{$short}::class", ...$quoted]);

        return "    /**\n"
            ."     * @return {$inverseType}<{$short}, \$this>\n"
            ."     */\n"
            ."    public function {$name}(): {$inverseType}\n"
            ."    {\n"
            ."        return \$this->{$inverse}({$call});\n"
            ."    }\n";
    }

    /**
     * The text of each inverse.
     *
     * @param  list<array{string, string, string, string}>  $inverses  each inverse's name, text, relation type and other model
     * @return list<string>
     */
    private static function methodsOf(array $inverses): array
    {
        return array_column($inverses, 1);
    }

    /**
     * The classes the inverses name: their relation types and the other models.
     *
     * @param  list<array{string, string, string, string}>  $inverses  each inverse's name, text, relation type and other model
     * @return list<string>
     */
    private static function importsOf(array $inverses): array
    {
        $imports = [];

        foreach ($inverses as [, , $type, $owner]) {
            $imports[] = self::RELATIONS.$type;
            $imports[] = $owner;
        }

        return array_values(array_unique($imports));
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a belongsTo gives its model a hasMany; a model already related to the other, and a narrowed relation, are left',
                        new InverseRelationWriter(),
                        [
                            'tests/Fixtures/RefactorTools/InverseRelations/Models/Shelf.php',
                            'tests/Fixtures/RefactorTools/InverseRelations/Models/Book.php',
                            'tests/Fixtures/RefactorTools/InverseRelations/Models/Library.php',
                            'tests/Fixtures/RefactorTools/InverseRelations/Models/Reader.php',
                        ],
                    ),
                ];
            }
        };
    }
}
