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
 * names no class, interface, trait or enum that is old: one in an App\Deprecated namespace, or whose doc comment carries
 * the deprecated tag. The old files themselves are never walked; a name is judged by its class. Each finding is
 * "path:line<TAB>class".
 *
 * @phpstan-type RebuiltDomain array{fact: 'domain', folder: string}
 * @phpstan-type NameUse array{fact: 'use', path: string, line: int, class: string}
 *
 * @extends ArchitectureValidator<RebuiltDomain|NameUse>
 */
final readonly class DeprecatedUseValidator extends ArchitectureValidator
{
    /**
     * The contract a rebuilt domain's class implements.
     */
    public const string DOMAIN_CONTRACT = 'App\\Engine\\Domains\\Contracts\\Domain';

    /**
     * The namespace of the old code moved aside whole.
     */
    private const string OLD_NAMESPACE = 'App\\Deprecated\\';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'deprecated-use:1';
    }

    public function collect(ParsedFile $file): array
    {
        $types = new NodeFinder()->findInstanceOf($file->statements, ClassLike::class);
        $facts = [];

        foreach ($types as $type) {
            if ($type->namespacedName !== null && self::isDomainClass($type)) {
                $facts[] = ['fact' => 'domain', 'folder' => dirname($file->path)];
            }
        }

        $relative = self::relativeOf($file->path);

        foreach (new NodeFinder()->findInstanceOf($file->statements, Name::class) as $name) {
            $class = $name->toString();

            if (self::isOld($file, $class)) {
                $facts[] = ['fact' => 'use', 'path' => $relative, 'line' => $name->getStartLine(), 'class' => $class];
            }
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
        $folders = [];

        foreach ($all as $fact) {
            if ($fact['fact'] === 'domain') {
                $folders[] = self::relativeOf($fact['folder']).'/';
            }
        }

        $findings = [];

        foreach ($all as $fact) {
            if ($fact['fact'] !== 'use') {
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

    /**
     * Whether a name the file uses is old code: in an App\Deprecated namespace, or a project class marked @deprecated.
     */
    private static function isOld(ParsedFile $file, string $class): bool
    {
        if (str_starts_with($class, self::OLD_NAMESPACE)) {
            return true;
        }

        $isProjectClass = str_starts_with($class, 'App\\') || str_starts_with($class, 'Domain\\') || str_starts_with($class, 'Tests\\');

        if (! $isProjectClass) {
            return false;
        }

        $comment = $file->reflectorOf($class)->flatMap(static fn ($reflector) => $reflector->documentationComment());

        return $comment->map(static fn (string $text): bool => str_contains($text, '@deprecated'))->getOrElse(false);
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
                            "tests/Deprecated/Fixtures/DeprecatedUse/Rebuilt/UsesOld.php:14\tTests\\Fixtures\\DeprecatedUse\\Old\\OldThing",
                            "tests/Deprecated/Fixtures/DeprecatedUse/Rebuilt/UsesOld.php:16\tTests\\Fixtures\\DeprecatedUse\\Old\\OldThing",
                            "tests/Deprecated/Fixtures/DeprecatedUse/Rebuilt/UsesOld.php:7\tTests\\Fixtures\\DeprecatedUse\\Old\\OldThing",
                        ],
                    ),
                ];
            }
        };
    }
}
