<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Enum_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\OverrideAttributeWriter;

/**
 * A method that overrides a method of a parent class, or fills in one of an interface, without #[Override]. With it PHP
 * refuses the class once that method is gone or has another name. Each fault is "location<TAB>method()".
 *
 * @extends CodeValidator<array{location: string, method: string, ancestors: list<string>}>
 */
final readonly class OverrideAttributeValidator extends CodeValidator
{
    /**
     * The constructor.
     */
    private const string CONSTRUCTOR = '__construct';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'override-attribute:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $unmarked = [];

        foreach ([
            Class_::class,
            Enum_::class,
        ] as $type) {
            foreach (NodeIndex::findInstanceOf($file->statements, $type) as $class) {
                $ancestors = self::ancestorsOf($class);

                foreach ($ancestors === [] ? [] : self::unmarkedMethodsOf($class) as $method) {
                    $unmarked[] = [
                        'location' => "{$file->path}:{$method->getStartLine()}",
                        'method' => $method->name->toString(),
                        'ancestors' => $ancestors,
                    ];
                }
            }
        }

        return $unmarked;
    }

    /**
     * The methods among the unmarked ones that override; what an ancestor declares is read now, as it may have changed
     * since the file was read.
     *
     * @param  array<string, list<array{location: string, method: string, ancestors: list<string>}>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $faults = [];

        foreach ($facts as $unmarked) {
            foreach ($unmarked as ['location' => $location, 'method' => $method, 'ancestors' => $ancestors]) {
                if (self::isDeclaredByAny($ancestors, $method)) {
                    $faults[] = "{$location}\t{$method}()";
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Mark each method that overrides another with #[Override]: php tools/refactor override-attributes --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new OverrideAttributeWriter();
    }

    /**
     * The methods of the class that override another and do not say so.
     *
     * @param  ClassLike  $class
     * @return list<ClassMethod>
     */
    public static function unmarkedOverridesOf(ClassLike $class): array
    {
        $ancestors = self::ancestorsOf($class);
        $isOverride = static fn (ClassMethod $method): bool => self::isDeclaredByAny($ancestors, $method->name->toString());

        return array_values(array_filter(self::unmarkedMethodsOf($class), $isOverride));
    }

    /**
     * The methods that could override another and carry no #[Override]: every one but the constructor and private ones.
     *
     * @param  ClassLike  $class
     * @return list<ClassMethod>
     */
    private static function unmarkedMethodsOf(ClassLike $class): array
    {
        $unmarked = [];

        foreach ($class->getMethods() as $method) {
            $canOverride = ! $method->isPrivate() && $method->name->toLowerString() !== self::CONSTRUCTOR;

            if ($canOverride && ! self::isMarked($method)) {
                $unmarked[] = $method;
            }
        }

        return $unmarked;
    }

    /**
     * The doc comments of the methods of that name in the class's parent and interfaces.
     *
     * @param  ClassLike  $class
     * @param  string  $method
     * @return list<string>
     */
    public static function overriddenCommentsOf(ClassLike $class, string $method): array
    {
        $comments = [];

        foreach (array_filter(self::ancestorsOf($class), ParsedFile::isLoadable(...)) as $ancestor) {
            $reflector = ParsedFile::reflectionOf($ancestor);

            if ($reflector->hasMethod($method)) {
                $comments[] = $reflector->method($method)->documentationComment()->getOrElse('');
            }
        }

        return $comments;
    }

    /**
     * Whether the method carries #[Override].
     */
    public static function isMarked(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (CodebaseTree::resolvedNameOf($attribute->name) === Override::class) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The parent class and the interfaces the class names.
     *
     * @param  ClassLike  $class
     * @return list<string>
     */
    private static function ancestorsOf(ClassLike $class): array
    {
        $parents = $class instanceof Class_ && $class->extends !== null ? [$class->extends] : [];
        $interfaces = $class instanceof Class_ || $class instanceof Enum_ ? $class->implements : [];

        return array_values(array_map(static fn (Name $name): string => CodebaseTree::resolvedNameOf($name), [
            ...$parents,
            ...$interfaces,
        ]));
    }

    /**
     * Whether one of the classes or interfaces has the method, its own or inherited, for its subtypes to override.
     *
     * @param  list<string>  $ancestors
     * @param  string  $method
     * @return bool
     */
    private static function isDeclaredByAny(array $ancestors, string $method): bool
    {
        foreach ($ancestors as $ancestor) {
            if (! ParsedFile::isLoadable($ancestor)) {
                continue;
            }

            $reflector = ParsedFile::reflectionOf($ancestor);

            if ($reflector->hasMethod($method) && ! $reflector->method($method)->isPrivate()) {
                return true;
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * A method of a parent class or an interface without the attribute is found; a marked, a private and a new one is not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/OverrideAttributes/Shelf.php';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'an override without the attribute is found, in an anonymous class and an enum too',
                        [
                            self::FIXTURE,
                        ],
                        [
                            self::FIXTURE.":19\tcount()",
                            self::FIXTURE.":50\tcount()",
                            self::FIXTURE.":62\tjsonSerialize()",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
