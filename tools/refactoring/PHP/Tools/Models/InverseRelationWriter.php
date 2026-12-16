<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Engine\Domains\DomainFolder;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\FailureSkipper;
use Tools\Refactoring\PHP\Support\ModelRelationReader;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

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
     * The relations divider.
     */
    private const string RELATIONS_DIVIDER = '    // ----------[ Relations ]----------';

    /**
     * The sections that come after the relations in a model, by the model section rule.
     */
    private const array LATER_DIVIDERS = [
        '    // ----------[ Internals ]----------',
        '    // ----------[ Scopes ]----------',
    ];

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
        $files = array_map(static fn (string $path): TreeFile => $tree->textFile($path), array_keys($missing));

        $this->eachFile($files, fn (TreeFile $file) => $this->write($tree, $file, $missing[$file->path]));
    }

    /**
     * The relations the class declares, as [owner class, method, kind, related class, arguments as written].
     *
     * @param  Class_  $class
     * @return list<array{string, string, string, string, list<string>}>
     */
    private static function relationsOf(Class_ $class): array
    {
        $owner = $class->namespacedName?->toString() ?? '';

        return array_map(static fn (array $relation): array => [
            $owner,
            ...$relation,
        ], ModelRelationReader::of($class));
    }

    /**
     * The inverse each related model lacks, by the file of that model: [method name, method text].
     *
     * @param  CodebaseTree  $tree
     * @param  list<array{string, string, string, string, list<string>}>  $relations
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

        return $namedDomain === '' || $namerDomain === $namedDomain;
    }

    /**
     * @param  string  $class
     * @return string
     */
    private static function domainOf(string $class): string
    {
        if (str_starts_with($class, 'Domain\\')) {
            return DomainFolder::nameOf($class);
        }

        return '';
    }

    /**
     * The inverse's name: the other model's name, plural for a many; when a belongsTo is named for its role rather
     * than its model (a user's defaultInbox), the role comes first (an inbox's defaultInboxUsers).
     *
     * @param  string  $type
     * @param  string  $owner
     * @param  string  $method
     * @param  string  $related
     * @param  list<string>  $keys  the relation's string arguments after its model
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
        $keyName = Str::beforeLast($keys[0] ?? '', '_id');
        $isKeyRole = $type !== 'belongsTo' && $keyName !== Str::snake($short) && str_ends_with($keyName, Str::snake($short));
        $keyed = $isKeyRole ? Str::camel($keyName) : $name;

        if ($isRole) {
            return $method.ucfirst($name);
        }

        return $keyed;
    }

    /**
     * The inverse relation's method, written as a model writes its relations.
     *
     * @param  string  $type
     * @param  string  $owner
     * @param  string  $method
     * @param  string  $name
     * @param  list<string>  $arguments
     * @return string
     */
    private static function inverseText(string $type, string $owner, string $method, string $name, array $arguments): string
    {
        $inverse = self::INVERSE_OF[$type];
        $short = ClassNameText::shortName($owner);
        $type = ucfirst($inverse);

        $keys = match ($type) {
            'belongsToMany' => array_filter([$arguments[0] ?? '', $arguments[2] ?? '', $arguments[1] ?? '']),
            // A belongsTo that names no key reads its method's name with _id; its inverse names that key, as the other
            // model may name its foreign key differently.
            'belongsTo' => array_filter([
                ($arguments[0] ?? '') === '' ? Str::snake($method).'_id' : $arguments[0],
                $arguments[1] ?? '',
            ]),
            default => array_filter([$arguments[0] ?? '', $arguments[1] ?? '']),
        };

        $quoted = array_map(static fn (string $key): string => "'{$key}'", array_values($keys));
        $call = implode(', ', ["{$short}::class", ...$quoted]);

        return "    /**\n"
            ."     * @return {$type}<{$short}, \$this>\n"
            ."     */\n"
            ."    public function {$name}(): {$type}\n"
            ."    {\n"
            ."        return \$this->{$inverse}({$call});\n"
            ."    }\n";
    }

    /**
     * Writes the model's missing inverses at the end of its relations section, opening one before its internals or
     * scopes when it has none, with the imports they need.
     *
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  list<array{string, string, string, string}>  $missing  each inverse's name, text, relation type and other model
     */
    private function write(CodebaseTree $tree, TreeFile $file, array $missing): void
    {
        $code = $tree->codeOf($file->path);
        $methods = implode("\n", array_map(static fn (array $inverse): string => $inverse[1], $missing));
        $types = array_unique(array_map(static fn (array $inverse): string => $inverse[2], $missing));
        $at = self::insertionPoint($code);
        $opensSection = ! str_contains($code, self::RELATIONS_DIVIDER);
        $content = $opensSection ? self::RELATIONS_DIVIDER."\n\n{$methods}" : $methods;
        // At the class's closing brace the block follows a method; before a section it is followed by one.
        $isClassEnd = substr($code, $at, 2) === "}\n";
        $block = $isClassEnd ? "\n{$content}" : "{$content}\n";
        $code = substr($code, 0, $at).$block.substr($code, $at);

        foreach ($types as $type) {
            $code = self::withImport($code, self::RELATIONS.$type);
        }

        foreach ($missing as [, , , $owner]) {
            $isNeighbour = str_contains($code, 'namespace '.ClassNameText::namespaceOf($owner).';');
            $code = $isNeighbour ? $code : self::withImport($code, $owner);
        }

        $file->rewriteText($code);
    }

    /**
     * Where the inverses go: before the section after the relations, or before the class's closing brace.
     */
    private static function insertionPoint(string $code): int
    {
        $relations = strpos($code, self::RELATIONS_DIVIDER);
        $from = $relations === false ? 0 : $relations + strlen(self::RELATIONS_DIVIDER);
        $next = strpos($code, '    // ----------[', $from + 1);

        if ($relations === false) {
            $later = array_filter(array_map(static fn (string $divider): int|false => strpos($code, $divider), self::LATER_DIVIDERS));
            $next = $later === [] ? false : min($later);
        }

        if ($next === false) {
            return (int) strrpos($code, "}\n");
        }

        return $next;
    }

    /**
     * @param  string  $code
     * @param  string  $class
     * @return string
     */
    private static function withImport(string $code, string $class): string
    {
        $line = "use {$class};";

        if (str_contains($code, "\n{$line}\n")) {
            return $code;
        }

        $lastImport = strrpos($code, "\nuse ");
        $at = $lastImport === false ? (int) strpos($code, ";\n", (int) strpos($code, 'namespace ')) + 2 : (int) strpos($code, "\n", $lastImport + 1) + 1;

        return substr($code, 0, $at).$line."\n".substr($code, $at);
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
