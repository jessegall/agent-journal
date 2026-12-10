<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Rebuild;

use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * A rebuilt domain uses no old code: every file in the folder of a class that implements the engine's Domain contract
 * names no class, interface, trait or enum whose doc comment carries @deprecated. Each finding is "path:line<TAB>class".
 *
 * @phpstan-type Deprecated array{fact: 'deprecated', class: string}
 * @phpstan-type RebuiltDomain array{fact: 'domain', folder: string}
 * @phpstan-type NameUse array{fact: 'use', path: string, line: int, class: string}
 *
 * @extends ArchitectureValidator<Deprecated|RebuiltDomain|NameUse>
 */
final readonly class DeprecatedUseValidator extends ArchitectureValidator
{
    /**
     * The contract a rebuilt domain's class implements.
     */
    public const string DOMAIN_CONTRACT = 'App\\Engine\\Domains\\Contracts\\Domain';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'deprecated-use:1';
    }

    public function readsDeprecatedFiles(): bool
    {
        return true;
    }

    public function collect(ParsedFile $file): array
    {
        $types = new NodeFinder()->findInstanceOf($file->statements, ClassLike::class);
        $facts = [];

        foreach ($types as $type) {
            if ($type->namespacedName === null) {
                continue;
            }

            if (self::isDeprecated($type)) {
                $facts[] = ['fact' => 'deprecated', 'class' => $type->namespacedName->toString()];
            }

            if (self::isDomainClass($type)) {
                $facts[] = ['fact' => 'domain', 'folder' => dirname($file->path)];
            }
        }

        $relative = self::relativeOf($file->path);

        foreach (new NodeFinder()->findInstanceOf($file->statements, Name::class) as $name) {
            $facts[] = ['fact' => 'use', 'path' => $relative, 'line' => $name->getStartLine(), 'class' => $name->toString()];
        }

        return $facts;
    }

    /**
     * Each use of a deprecated type inside a rebuilt domain's folder, once per line and type.
     *
     * @param  array<string, list<Deprecated|RebuiltDomain|NameUse>>  $facts
     * @return list<string>
     */
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $deprecated = [];
        $folders = [];

        foreach ($all as $fact) {
            if ($fact['fact'] === 'deprecated') {
                $deprecated[$fact['class']] = true;
            } elseif ($fact['fact'] === 'domain') {
                $folders[] = self::relativeOf($fact['folder']).'/';
            }
        }

        $findings = [];

        foreach ($all as $fact) {
            if ($fact['fact'] !== 'use' || ! isset($deprecated[$fact['class']])) {
                continue;
            }

            if (array_any($folders, static fn (string $folder) => str_starts_with($fact['path'], $folder))) {
                $findings["{$fact['path']}:{$fact['line']}\t{$fact['class']}"] = true;
            }
        }

        $found = array_keys($findings);
        sort($found);

        return $found;
    }

    public function message(): string
    {
        return 'A rebuilt domain uses no @deprecated code: build what it needs on the engine instead.';
    }

    private static function isDeprecated(ClassLike $type): bool
    {
        $doc = $type->getDocComment();

        return $doc !== null && str_contains($doc->getText(), '@deprecated');
    }

    private static function isDomainClass(ClassLike $type): bool
    {
        if (! $type instanceof Class_) {
            return false;
        }

        return array_any($type->implements, static fn (Name $contract) => $contract->toString() === self::DOMAIN_CONTRACT);
    }

    private static function relativeOf(string $path): string
    {
        return ltrim(substr($path, strlen(base_path())), '/');
    }

    // ----------[ Tests ]----------

    /**
     * A rebuilt domain's file that names a deprecated class is found; the same use outside a rebuilt domain is not.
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
                        'a rebuilt domain using a deprecated class is found, and an old folder using it is not',
                        ['tests/Deprecated/Fixtures/DeprecatedUse'],
                        [
                            "tests/Deprecated/Fixtures/DeprecatedUse/Rebuilt/UsesOld.php:7\tTests\\Fixtures\\DeprecatedUse\\Old\\OldThing",
                            "tests/Deprecated/Fixtures/DeprecatedUse/Rebuilt/UsesOld.php:14\tTests\\Fixtures\\DeprecatedUse\\Old\\OldThing",
                            "tests/Deprecated/Fixtures/DeprecatedUse/Rebuilt/UsesOld.php:16\tTests\\Fixtures\\DeprecatedUse\\Old\\OldThing",
                        ],
                    ),
                ];
            }
        };
    }
}
