<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The engine and every rebuilt domain name a class for what it is in plain programming terms: never a List, Map,
 * Catalogue or the like, which hide what kind of class it is (a registry is a Registry). A rebuilt domain is the folder
 * of a class that implements the engine's Domain contract. Each finding is "path<TAB>class".
 *
 * @phpstan-type Declared array{fact: 'class', path: string, class: string}
 * @phpstan-type RebuiltDomain array{fact: 'domain', folder: string}
 *
 * @extends ArchitectureValidator<Declared|RebuiltDomain>
 */
final readonly class ClassTermValidator extends ArchitectureValidator
{
    /**
     * The endings that hide what kind of class a class is.
     */
    private const string HIDDEN_KIND = '/(List|Map|Catalogue|Catalog|Directory|Book|Lookup)$/';

    private const string DOMAIN_CONTRACT = 'App\\Engine\\Domains\\Contracts\\Domain';

    private const string ENGINE_FOLDER = 'app/Engine/';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'class-term:1';
    }

    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $facts = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, ClassLike::class) as $type) {
            if ($type->name === null) {
                continue;
            }

            $facts[] = ['fact' => 'class', 'path' => $relative, 'class' => $type->name->toString()];

            if (self::isDomainClass($type)) {
                $facts[] = ['fact' => 'domain', 'folder' => dirname($relative).'/'];
            }
        }

        return $facts;
    }

    /**
     * @param  array<string, list<Declared|RebuiltDomain>>  $facts
     * @return list<string>
     */
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $folders = [self::ENGINE_FOLDER];

        foreach ($all as $fact) {
            if ($fact['fact'] === 'domain') {
                $folders[] = $fact['folder'];
            }
        }

        $findings = [];

        foreach ($all as $fact) {
            if ($fact['fact'] !== 'class' || preg_match(self::HIDDEN_KIND, $fact['class']) !== 1) {
                continue;
            }

            if (array_any($folders, static fn (string $folder) => str_starts_with($fact['path'], $folder))) {
                $findings[] = "{$fact['path']}\t{$fact['class']}";
            }
        }

        sort($findings);

        return $findings;
    }

    public function message(): string
    {
        return 'Name the class for what it is in programming terms, such as a Registry, a Resolver or a Collector.';
    }

    private static function isDomainClass(ClassLike $type): bool
    {
        if (! $type instanceof Class_) {
            return false;
        }

        return array_any($type->implements, static fn (Name $contract) => $contract->toString() === self::DOMAIN_CONTRACT);
    }

    // ----------[ Tests ]----------

    /**
     * A rebuilt domain's class named a Map is found; a registry is not, and an old folder is not judged.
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
                return [
                    new FixtureCase(
                        'a class named for a hidden kind in a rebuilt domain is found',
                        ['tests/Fixtures/ClassTerm'],
                        ["tests/Fixtures/ClassTerm/Rebuilt/HandlerMap.php\tHandlerMap"],
                    ),
                ];
            }
        };
    }
}
