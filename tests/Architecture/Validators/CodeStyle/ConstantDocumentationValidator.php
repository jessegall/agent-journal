<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\ConstantDocumentationCleaner;

/**
 * Finds a constant whose doc comment only repeats its name, such as "The status file." above STATUS_FILE. Each finding is
 * "<line><TAB><constant>", the first such constant of a class.
 *
 * @extends CodeValidator<string>
 */
final readonly class ConstantDocumentationValidator extends CodeValidator
{
    /**
     * The words of a comment that say nothing of their own.
     */
    private const array EMPTY_WORDS = ['the', 'a', 'an', 'of', 'its'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'constant-doc-block:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            foreach (array_slice(self::repeatedConstantsOf($class), 0, 1) as $constant) {
                $faults[] = "{$constant->getStartLine()}\t{$constant->consts[0]->name->toString()}";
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
        return 'The comment of a constant says what its name does not, or it is left out. Remove the others with php tools/refactor constant-doc-blocks --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ConstantDocumentationCleaner();
    }

    /**
     * The constant declarations of the class whose comment only repeats their name, in their order.
     *
     * @param  ClassLike  $class
     * @return list<ClassConst>
     */
    public static function repeatedConstantsOf(ClassLike $class): array
    {
        return array_values(array_filter($class->getConstants(), self::repeatsName(...)));
    }

    /**
     * Whether every word of the constant's comment stands in its name already.
     */
    private static function repeatsName(ClassConst $constant): bool
    {
        $comment = $constant->getDocComment();

        if ($comment === null) {
            return false;
        }

        preg_match_all('/[a-z0-9@]+/', strtolower($comment->getText()), $said);

        $name = explode('_', strtolower($constant->consts[0]->name->toString()));

        return array_diff($said[0], $name, self::EMPTY_WORDS) === [];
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
                        'a comment that only repeats the name is found, one that says more and a constant without one are not',
                        ['tests/Fixtures/ConstantDocBlocks/Lamps.php'],
                        ["20\tSTATUS_FILE"],
                    ),
                ];
            }
        };
    }
}
