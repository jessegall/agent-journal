<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\ConstantDocumentationWriter;

/**
 * Finds a class with a doc comment anywhere, on itself or on one of its members, and a constant without one. Each finding
 * is "<line><TAB><constant>", the first constant without one.
 *
 * @extends CodeValidator<string>
 */
final readonly class ConstantDocumentationValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'constant-doc-block:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $bare = self::bareConstantsOf($class);

            if ($bare !== [] && self::isDocumented($class)) {
                $faults[] = "{$bare[0]->getStartLine()}\t{$bare[0]->consts[0]->name->toString()}";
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
        return 'Once anything in a class has a doc comment, every constant has one too. Write them with php tools/refactor constant-doc-blocks --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ConstantDocumentationWriter();
    }

    /**
     * The constant declarations of the class without a doc comment, in their order.
     *
     * @param  ClassLike  $class
     * @return list<ClassConst>
     */
    public static function bareConstantsOf(ClassLike $class): array
    {
        $isBare = static fn (ClassConst $constant): bool => $constant->getDocComment() === null;

        return array_values(array_filter($class->getConstants(), $isBare));
    }

    /**
     * Whether the class or any of its members has a doc comment.
     */
    public static function isDocumented(ClassLike $class): bool
    {
        $hasComment = static fn (Node $node): bool => $node->getDocComment() !== null;

        return $class->getDocComment() !== null || array_any($class->stmts, $hasComment);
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
                        'a documented class with a bare constant is found, a class with no doc comment at all is not',
                        [
                            'tests/Fixtures/ConstantDocBlocks/Lamps.php',
                        ],
                        [
                            "16\tSTATUS_FILE",
                            "31\tWATTS",
                        ],
                    ),
                ];
            }
        };
    }
}
