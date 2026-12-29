<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Rebuild;

use App\Engine\Domains\DomainFolder;
use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A rebuilt domain uses nothing marked `@deprecated`: no file in its folder names a type in the `App\Deprecated`
 * namespace or one whose doc comment carries the tag. Each finding is "path:line<TAB>class".
 *
 * @phpstan-type RebuiltDomain array{fact: 'domain', folder: string}
 * @phpstan-type NameUse array{fact: 'use', path: string, line: int, class: string}
 *
 * @extends CodeValidator<RebuiltDomain|NameUse>
 */
final readonly class DeprecatedUseValidator extends CodeValidator
{
    /**
     * The contract a rebuilt domain's class implements.
     */
    public const string DOMAIN_CONTRACT = 'App\\Engine\\Domains\\Contracts\\Domain';

    /**
     * The namespace of the code marked `@deprecated`, moved aside whole.
     */
    private const string OLD_NAMESPACE = 'App\\Deprecated\\';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'deprecated-use:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $types = new NodeFinder()->findInstanceOf($file->statements, ClassLike::class);
        $facts = [];

        foreach ($types as $type) {
            if ($type->namespacedName !== null && self::isDomainClass($type)) {
                $facts[] = [
                    'fact' => 'domain',
                    'folder' => dirname($file->path),
                ];
            }
        }

        $relative = self::relativeOf($file->path);

        foreach (new NodeFinder()->findInstanceOf($file->statements, Name::class) as $name) {
            $class = $name->toString();

            if (self::isOld($file, $class)) {
                $facts[] = [
                    'fact' => 'use',
                    'path' => $relative,
                    'line' => $name->getStartLine(),
                    'class' => $class,
                ];
            }
        }

        return $facts;
    }

    /**
     * Each use of a type marked `@deprecated` inside a rebuilt domain's folder, once per line and type.
     *
     * @param  array<string, list<RebuiltDomain|NameUse>>  $facts
     * @return list<string>
     */
    #[Override]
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A rebuilt domain uses no @deprecated code: build what it needs on the engine instead.';
    }

    /**
     * Whether a name the file uses is in the `App\Deprecated` namespace or is a project class marked `@deprecated`.
     */
    private static function isOld(ParsedFile $file, string $class): bool
    {
        if (str_starts_with($class, self::OLD_NAMESPACE)) {
            return true;
        }

        $isProjectClass = str_starts_with($class, 'App\\') || str_starts_with($class, 'Domain\\') || DomainFolder::isInExtension($class) || str_starts_with($class, 'Tests\\');

        if (! $isProjectClass) {
            return false;
        }

        $comment = $file->reflectorOf($class)->flatMap(static fn ($reflector) => $reflector->documentationComment());

        return $comment->map(str_contains(?, '@deprecated'))->getOrElse(false);
    }

    /**
     * @param  ClassLike  $type
     * @return bool
     */
    private static function isDomainClass(ClassLike $type): bool
    {
        if (! $type instanceof Class_) {
            return false;
        }

        return array_any(
            $type->implements,
            static fn (Name $contract) => $contract->toString() === self::DOMAIN_CONTRACT,
        );
    }

    /**
     * @param  string  $path
     * @return string
     */
    private static function relativeOf(string $path): string
    {
        return ltrim(substr($path, strlen(base_path())), '/');
    }

    // ----------[ Tests ]----------

    /**
     * A rebuilt domain's file that names a class marked `@deprecated` is found; the same use outside a rebuilt domain is not.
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
                        'a rebuilt domain using a deprecated class is found, and an old folder using it is not',
                        ['tests/Fixtures/DeprecatedUse'],
                        [
                            "tests/Fixtures/DeprecatedUse/Rebuilt/UsesOld.php:14\tTests\\Fixtures\\DeprecatedUse\\Old\\OldThing",
                            "tests/Fixtures/DeprecatedUse/Rebuilt/UsesOld.php:16\tTests\\Fixtures\\DeprecatedUse\\Old\\OldThing",
                            "tests/Fixtures/DeprecatedUse/Rebuilt/UsesOld.php:7\tTests\\Fixtures\\DeprecatedUse\\Old\\OldThing",
                        ],
                    ),
                ];
            }
        };
    }
}
