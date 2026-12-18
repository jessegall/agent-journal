<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Splits each generated `@property ClearableOption<T> $column` line of a model's doc comment into a read line and a
 * write line: a column reads as its ClearableOption and is given the plain value or an Option of it, as its cast takes
 * both. composer models:docs runs it after ide-helper writes the doc comments.
 */
final class OptionPropertyWriter extends RefactorTool
{
    /**
     * A generated property line of a clearable Option column: its type, the type it holds and the column's name.
     */
    private const string PROPERTY_LINE = '/^(\s*\*\s*)@property\s+(\\\\?[\w\\\\]*ClearableOption)<(.+)>\s+(\$\w+)\s*$/m';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->splitOptionProperties(...),
        ];
    }

    /**
     * Writes the read and the write line of each clearable Option column of every model.
     */
    private function splitOptionProperties(CodebaseTree $tree): void
    {
        foreach ($tree->files(['@property ']) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                self::splitIn($file, $class);
            }
        }
    }

    /**
     * Writes the read and the write line of each clearable Option column the class's doc comment names.
     */
    private static function splitIn(TreeFile $file, Class_ $class): void
    {
        $comment = $class->getDocComment();

        if ($comment === null) {
            return;
        }

        $text = (string) preg_replace_callback(self::PROPERTY_LINE, self::readAndWriteLines(...), $comment->getText());

        if ($text !== $comment->getText()) {
            $class->setDocComment(new Doc($text));

            $file->markChanged();
        }
    }

    /**
     * The read and the write line of a matched property line; a time column, named `*_at`, also takes a time.
     *
     * @param  array<int, string>  $match
     * @return string
     */
    private static function readAndWriteLines(array $match): string
    {
        [, $indent, $optionType, $heldType, $column] = $match;

        $writeType = "{$heldType}|\\App\\Engine\\Options\\Option<{$heldType}>";

        if (str_ends_with($column, '_at')) {
            $writeType .= '|\\DateTimeInterface';
        }

        return "{$indent}@property-read {$optionType}<{$heldType}> {$column}\n{$indent}@property-write {$writeType} {$column}";
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'an Option column reads as its ClearableOption and takes its value or an Option of it',
                        new OptionPropertyWriter(),
                        [
                            'tests/Fixtures/RefactorTools/OptionPropertyWrites/Lamp.php',
                        ],
                    ),
                ];
            }
        };
    }
}
