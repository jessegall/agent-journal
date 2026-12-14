<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\MethodDocumentationWriter;

/**
 * Finds a class where some methods have a doc block and others have none. Constructors and tests do not count. Each finding is
 * "<line><TAB><method>", the first method without one.
 *
 * @extends CodeValidator<string>
 */
final readonly class MixedDocumentationValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'mixed-doc-block:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            if (self::isMixed($class)) {
                $bare = self::bareMethodsOf($class)[0];

                $faults[] = "{$bare->getStartLine()}\t{$bare->name->toString()}()";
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
        return 'In one class every method has a doc block, or none has. Make them alike with php tools/refactor doc-blocks --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new MethodDocumentationWriter();
    }

    /**
     * Whether some methods of the class have a doc block and others have none.
     */
    public static function isMixed(ClassLike $class): bool
    {
        return self::documentedMethodsOf($class) !== [] && self::bareMethodsOf($class) !== [];
    }

    /**
     * The methods of the class with a doc block.
     *
     * @param  ClassLike  $class
     * @return list<ClassMethod>
     */
    public static function documentedMethodsOf(ClassLike $class): array
    {
        $isDocumented = static fn (ClassMethod $method): bool => $method->getDocComment() !== null;

        return array_values(array_filter(self::countedMethodsOf($class), $isDocumented));
    }

    /**
     * The methods of the class without a doc block.
     *
     * @param  ClassLike  $class
     * @return list<ClassMethod>
     */
    public static function bareMethodsOf(ClassLike $class): array
    {
        $isBare = static fn (ClassMethod $method): bool => $method->getDocComment() === null;

        return array_values(array_filter(self::countedMethodsOf($class), $isBare));
    }

    /**
     * The methods that count: every one but a constructor and a test.
     *
     * @param  ClassLike  $class
     * @return list<ClassMethod>
     */
    private static function countedMethodsOf(ClassLike $class): array
    {
        $counted = [];

        foreach ($class->getMethods() as $method) {
            $isTest = str_starts_with($method->name->toString(), 'test_');

            if (! $isTest && $method->name->toLowerString() !== '__construct') {
                $counted[] = $method;
            }
        }

        return $counted;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                        'a class with a doc block on some of its methods is found, its constructor and tests do not count',
                        [
                            'tests/Fixtures/MixedDocBlocks/Shelves.php',
                        ],
                        [
                            "26\tlabel()",
                            "44\tlabel()",
                            "66\tsize()",
                        ],
                    ),
                ];
            }
        };
    }
}
