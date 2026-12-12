<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\BlankLineAfterBlockWriter;

/**
 * A statement that follows a closing brace standing alone on its line has a blank line above it.
 *
 * @extends CodeValidator<string>
 */
final readonly class BlankLineAfterBlockValidator extends CodeValidator
{
    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'blank-line-after-block:1';
    }

    /**
     * The code and its tests, outside the fixtures.
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('app'),
            ...self::domainCode(),
            ...array_values(array_filter(self::pathsMatching('tests/*'), self::isOutsideFixtures(...))),
            ...self::domainFolders('tests'),
        ];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (self::crowdedIn($file->statements, $file->code) as $statement) {
            $faults[] = "{$statement->getStartLine()}\tno blank line after the block above";
        }

        return $faults;
    }

    #[Override]
    public function message(): string
    {
        return 'Leave a blank line after the block. Fix them all with php tools/refactor blank-line-after-block --apply';
    }

    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new BlankLineAfterBlockWriter();
    }

    /**
     * Each statement whose sibling before it ends in a closing brace alone on its line, on the line right above it.
     *
     * @param  array<Node>  $statements
     * @return list<Stmt>
     */
    public static function crowdedIn(array $statements, string $code): array
    {
        $crowded = [];

        foreach ([$statements, ...self::statementListsIn($statements)] as $list) {
            for ($position = 1; $position < count($list); $position++) {
                $previous = $list[$position - 1];
                $next = $list[$position];
                $isCrowded = $previous instanceof Stmt && $next instanceof Stmt && self::endsInLoneBrace($previous, $code)
                    && self::firstLineOf($next) === $previous->getEndLine() + 1;

                if ($isCrowded) {
                    $crowded[] = $next;
                }
            }
        }

        return $crowded;
    }

    /**
     * Every list of statements the nodes hold, at any depth.
     *
     * @param  array<Node>  $statements
     * @return list<list<Node>>
     */
    private static function statementListsIn(array $statements): array
    {
        $lists = [];

        foreach (NodeIndex::find($statements, static fn (Node $node): bool => true) as $node) {
            foreach ($node->getSubNodeNames() as $name) {
                $value = $node->$name;

                if (is_array($value) && $value !== [] && array_is_list($value) && $value[0] instanceof Stmt) {
                    $lists[] = $value;
                }
            }
        }

        return $lists;
    }

    /**
     * Whether the statement ends in a closing brace that stands alone on its line.
     */
    private static function endsInLoneBrace(Stmt $statement, string $code): bool
    {
        $end = $statement->getEndFilePos();
        $lineStart = strrpos(substr($code, 0, $end), "\n");
        $before = substr($code, $lineStart === false ? 0 : $lineStart + 1, $end - ($lineStart === false ? 0 : $lineStart + 1));

        return ($code[$end] ?? '') === '}' && trim($before) === '';
    }

    /**
     * The first line of the statement, its comments included.
     */
    private static function firstLineOf(Stmt $statement): int
    {
        $comments = $statement->getComments();

        return $comments === [] ? $statement->getStartLine() : $comments[0]->getStartLine();
    }

    /**
     * Whether a path of the tests folder lies outside its fixtures, which keep their own faults.
     */
    private static function isOutsideFixtures(string $path): bool
    {
        return basename(rtrim($path, '/')) !== 'Fixtures';
    }

    // ----------[ Tests ]----------

    /**
     * A statement right below a block's closing brace is found; one after a blank line, or a brace with code before it
     * on its line, passes.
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
                        'a statement right below a closing brace is found, one after a blank line passes',
                        ['tests/Fixtures/BlankLinesAfterBlocks/Counter.php'],
                        ["21\tno blank line after the block above"],
                    ),
                ];
            }
        };
    }
}
