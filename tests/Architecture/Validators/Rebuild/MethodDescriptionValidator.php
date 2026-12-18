<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Rebuild;

use App\Engine\Options\Option;
use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every method of the rebuilt code says in a line of its doc comment what it does or gives back. A test method and a
 * constructor need none, a method that implements a described one inherits its description, and one that implements a
 * vendor's method needs none either. Each finding is "path:line<TAB>Class::method<TAB>what it needs".
 *
 * @phpstan-type RebuiltDomain array{fact: 'domain', folder: string}
 * @phpstan-type DeclaredClass array{fact: 'class', class: string, parents: list<string>, described: list<string>}
 * @phpstan-type Undescribed array{fact: 'undescribed', path: string, line: int, method: string, class: string, name: string}
 *
 * @extends CodeValidator<RebuiltDomain|DeclaredClass|Undescribed>
 */
final readonly class MethodDescriptionValidator extends CodeValidator
{
    /**
     * The folders of the rebuilt code outside the domains.
     */
    private const array REBUILT_FOLDERS = [
        'app/Engine/',
        'app/Http/',
        'app/Mcp/',
        'app/Drivers/',
        'app/Casts/',
        'app/Models/',
        'tests/Engine/',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'method-description:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = self::relativeOf($file->path);
        $facts = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, ClassLike::class) as $type) {
            if (self::isDomainClass($type)) {
                $facts[] = [
                    'fact' => 'domain',
                    'folder' => self::domainFolderOf($relative),
                ];
            }

            $class = $type->namespacedName?->toString() ?? '';

            $facts[] = [
                'fact' => 'class',
                'class' => $class,
                'parents' => self::parentsOf($type),
                'described' => self::describedMethodsOf($type),
            ];

            foreach ($type->getMethods() as $method) {
                if (self::needsDescription($file, $class, $method)) {
                    $name = ($type->name?->toString() ?? 'class@anonymous').'::'.$method->name->toString();

                    $facts[] = [
                        'fact' => 'undescribed',
                        'path' => $relative,
                        'line' => $method->getStartLine(),
                        'method' => "{$name}\tdescription",
                        'class' => $class,
                        'name' => $method->name->toString(),
                    ];
                }
            }
        }

        return $facts;
    }

    /**
     * Each method without a description in the rebuilt code that inherits none from a method of the project it fills in.
     *
     * @param  array<string, list<RebuiltDomain|DeclaredClass|Undescribed>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $folders = self::REBUILT_FOLDERS;

        foreach ($all as $fact) {
            if ($fact['fact'] === 'domain') {
                $folders[] = $fact['folder'];
            }
        }

        $classes = [];

        foreach ($all as $fact) {
            if ($fact['fact'] === 'class') {
                $classes[$fact['class']] = $fact;
            }
        }

        $findings = [];

        foreach ($all as $fact) {
            if ($fact['fact'] !== 'undescribed' || self::inheritsDescription($classes, $fact['class'], $fact['name'])) {
                continue;
            }

            if (array_any($folders, static fn (string $folder): bool => str_starts_with($fact['path'], $folder))) {
                $findings[] = "{$fact['path']}:{$fact['line']}\t{$fact['method']}";
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Every method says in one line of its doc comment what it does or gives back: short, to the point.';
    }

    /**
     * Whether the method has no description of its own and fills in no method of the vendor's, such as Laravel's or PHP's.
     */
    private static function needsDescription(ParsedFile $file, string $class, ClassMethod $method): bool
    {
        if (self::isExempt($method) || self::isDescribed($method)) {
            return false;
        }

        return ! self::implementsVendorMethod($file, $class, $method->name->toString());
    }

    /**
     * The classes and interfaces the class extends or implements, by their full names.
     *
     * @param  ClassLike  $type
     * @return list<string>
     */
    private static function parentsOf(ClassLike $type): array
    {
        $names = match (true) {
            $type instanceof Class_ => [
                ...Option::fromValue($type->extends),
                ...$type->implements,
            ],
            $type instanceof Interface_ => $type->extends,
            $type instanceof Enum_ => $type->implements,
            default => [],
        };

        return array_values(array_map(static fn (Name $name): string => $name->toString(), $names));
    }

    /**
     * The names of the class's methods that carry a description.
     *
     * @param  ClassLike  $type
     * @return list<string>
     */
    private static function describedMethodsOf(ClassLike $type): array
    {
        $described = array_filter($type->getMethods(), self::isDescribed(...));

        return array_values(array_map(static fn (ClassMethod $method): string => $method->name->toString(), $described));
    }

    /**
     * Whether a class or interface of the walk that the class extends or implements, at any depth, describes the method.
     *
     * @param  array<string, DeclaredClass>  $classes
     * @param  string  $class
     * @param  string  $method
     * @return bool
     */
    private static function inheritsDescription(array $classes, string $class, string $method): bool
    {
        $waiting = $classes[$class]['parents'] ?? [];
        $seen = [];

        while ($waiting !== []) {
            $ancestor = array_shift($waiting);

            if (isset($seen[$ancestor]) || ! isset($classes[$ancestor])) {
                continue;
            }

            $seen[$ancestor] = true;

            if (in_array($method, $classes[$ancestor]['described'], true)) {
                return true;
            }

            $waiting = [
                ...$waiting,
                ...$classes[$ancestor]['parents'],
            ];
        }

        return false;
    }

    /**
     * Whether the method overrides or implements a method the project does not declare, such as Laravel's or PHP's.
     */
    private static function implementsVendorMethod(ParsedFile $file, string $class, string $method): bool
    {
        $reflector = $file->reflectorOf($class);

        if ($reflector->isEmpty() || ! $reflector->get()->hasMethod($method)) {
            return false;
        }

        $prototype = $reflector->get()->method($method)->prototype();

        while ($prototype->isDefined()) {
            $path = $prototype->get()->fileName()->getOrElse('');

            if ($path === '' || str_contains($path, '/vendor/')) {
                return true;
            }

            $prototype = $prototype->get()->prototype();
        }

        return false;
    }

    /**
     * Whether the method needs no description: a test, or a constructor.
     */
    private static function isExempt(ClassMethod $method): bool
    {
        $name = $method->name->toString();

        return str_starts_with($name, 'test_') || $name === '__construct';
    }

    /**
     * Whether the method's doc comment holds a line of text that is not a tag.
     */
    private static function isDescribed(ClassMethod $method): bool
    {
        $document = $method->getDocComment();

        return $document !== null && self::hasDescriptionLine($document->getText());
    }

    /**
     * Whether a doc comment holds a line of text that is not a tag.
     */
    private static function hasDescriptionLine(string $comment): bool
    {
        foreach (explode("\n", $comment) as $line) {
            $text = trim(ltrim(trim($line), '/*'));

            if ($text !== '' && ! str_starts_with($text, '@')) {
                return true;
            }
        }

        return false;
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

        return array_any($type->implements, static fn (Name $contract) => $contract->toString() === DeprecatedUseValidator::DOMAIN_CONTRACT);
    }

    /**
     * The domain's own folder, its src and tests included, from its domain class's path.
     */
    private static function domainFolderOf(string $relative): string
    {
        $folder = dirname($relative);

        return (str_ends_with($folder, '/src') ? dirname($folder) : $folder).'/';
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
     * A rebuilt domain's undescribed method is found; a described one, a test and a constructor are not.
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
                        'a rebuilt domain\'s own method needs a description, and one that fills in a contract needs none',
                        [
                            'tests/Fixtures/MethodDescriptions',
                            'app/Engine/Domains/Contracts/Domain.php',
                        ],
                        [
                            "tests/Fixtures/MethodDescriptions/Shelf.php:30\tShelf::label\tdescription",
                            "tests/Fixtures/MethodDescriptions/Shelf.php:38\tShelf::books\tdescription",
                            "tests/Fixtures/MethodDescriptions/WallCupboard.php:20\tWallCupboard::doors\tdescription",
                        ],
                    ),
                ];
            }
        };
    }
}
