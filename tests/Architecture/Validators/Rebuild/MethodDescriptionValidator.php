<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Rebuild;

use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Every method of the rebuilt code says in a line of its doc comment what it does or gives back: the engine, the app's
 * pages, tools and drivers, and each rebuilt domain. A test method and a constructor need none, a method that
 * overrides or implements a described one inherits its description, and one that implements a vendor's method needs
 * only a doc comment, its tags enough. Each finding is "path:line<TAB>Class::method<TAB>what it needs".
 *
 * @phpstan-type RebuiltDomain array{fact: 'domain', folder: string}
 * @phpstan-type Undescribed array{fact: 'undescribed', path: string, line: int, method: string}
 *
 * @extends ArchitectureValidator<RebuiltDomain|Undescribed>
 */
final readonly class MethodDescriptionValidator extends ArchitectureValidator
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
        'engine-tests/',
    ];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'method-description:1';
    }

    public function collect(ParsedFile $file): array
    {
        $relative = self::relativeOf($file->path);
        $facts = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, ClassLike::class) as $type) {
            if (self::isDomainClass($type)) {
                $facts[] = ['fact' => 'domain', 'folder' => self::domainFolderOf($relative)];
            }

            $class = $type->namespacedName?->toString() ?? '';

            foreach ($type->getMethods() as $method) {
                $need = self::needOf($file, $class, $method);

                if ($need !== '') {
                    $name = ($type->name?->toString() ?? 'class@anonymous').'::'.$method->name->toString();
                    $facts[] = ['fact' => 'undescribed', 'path' => $relative, 'line' => $method->getStartLine(), 'method' => "{$name}\t{$need}"];
                }
            }
        }

        return $facts;
    }

    /**
     * Each method without a description in the rebuilt code.
     *
     * @param  array<string, list<RebuiltDomain|Undescribed>>  $facts
     * @return list<string>
     */
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $folders = self::REBUILT_FOLDERS;

        foreach ($all as $fact) {
            if ($fact['fact'] === 'domain') {
                $folders[] = $fact['folder'];
            }
        }

        $findings = [];

        foreach ($all as $fact) {
            $isRebuilt = $fact['fact'] === 'undescribed'
                && array_any($folders, static fn (string $folder): bool => str_starts_with($fact['path'], $folder));

            if ($isRebuilt) {
                $findings[] = "{$fact['path']}:{$fact['line']}\t{$fact['method']}";
            }
        }

        sort($findings);

        return $findings;
    }

    public function message(): string
    {
        return 'Every method says in one line of its doc comment what it does or gives back: short, to the point.';
    }

    /**
     * What the method still needs: "description" for one of the project's own, "doc comment" for one that implements a
     * vendor's method, which its tags alone may document; nothing when it has what it needs.
     */
    private static function needOf(ParsedFile $file, string $class, ClassMethod $method): string
    {
        if (self::isExempt($method) || self::isDescribed($method)) {
            return '';
        }

        $name = $method->name->toString();

        if (self::inheritsDescription($file, $class, $name)) {
            return '';
        }

        if (! self::implementsVendorMethod($file, $class, $name)) {
            return 'description';
        }

        return $method->getDocComment() === null ? 'doc comment' : '';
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
        $doc = $method->getDocComment();

        return $doc !== null && self::hasDescriptionLine($doc->getText());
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
     * Whether a method the class overrides or implements, up its parents and interfaces, carries a description.
     */
    private static function inheritsDescription(ParsedFile $file, string $class, string $method): bool
    {
        $reflector = $file->reflectorOf($class);

        if ($reflector->isEmpty() || ! $reflector->get()->hasMethod($method)) {
            return false;
        }

        $prototype = $reflector->get()->method($method)->prototype();

        while ($prototype->isDefined()) {
            $comment = $prototype->get()->documentationComment()->getOrElse('');

            if (self::hasDescriptionLine($comment)) {
                return true;
            }

            $prototype = $prototype->get()->prototype();
        }

        return false;
    }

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

    private static function relativeOf(string $path): string
    {
        return ltrim(substr($path, strlen(base_path())), '/');
    }

    // ----------[ Tests ]----------

    /**
     * A rebuilt domain's undescribed method is found; a described one, a test and a constructor are not.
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
                        'a rebuilt domain\'s own method needs a description, a vendor\'s only a doc comment, and a contract\'s is inherited',
                        ['tests/Fixtures/MethodDescriptions'],
                        [
                            "tests/Fixtures/MethodDescriptions/Shelf.php:30\tShelf::label\tdescription",
                            "tests/Fixtures/MethodDescriptions/Shelf.php:38\tShelf::books\tdescription",
                            "tests/Fixtures/MethodDescriptions/Shelf.php:45\tShelf::jsonSerialize\tdoc comment",
                        ],
                    ),
                ];
            }
        };
    }
}
