<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Engine\Options\ClearableOption;
use Override;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\NullColumnReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what NullColumnValidator finds: $this->folder = null becomes $this->folder->clear(), and each column a model
 * clears casts to ClearableOption. Run as php tools/refactor option-clears [--apply].
 */
final class OptionClearWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a write.
     */
    private const array MENTIONS = [
        '= null;',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->clearColumns(...),
            $this->castClearedColumns(...),
        ];
    }

    /**
     * Empties each Option column through clear().
     */
    private function clearColumns(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                foreach (NullColumnReader::writesIn($class) as [$statement, $column]) {
                    $statement->expr = new MethodCall($column, 'clear');

                    $file->markChanged();
                }
            }
        }
    }

    /**
     * Casts each column a model clears to ClearableOption, the one Option that can clear its column.
     */
    private function castClearedColumns(CodebaseTree $tree): void
    {
        foreach ($tree->files(['->clear()']) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $cleared = self::clearedColumnsOf($class);
                $casts = $class->getMethod('casts');

                foreach ($casts === null ? [] : $file::findIn($casts->stmts ?? [], self::isCastItem(...)) as $item) {
                    $isCleared = $item->key instanceof String_ && isset($cleared[$item->key->value]);

                    if ($isCleared && self::castToClearable($item)) {
                        $file->import(ClearableOption::class);

                        $file->markChanged();
                    }
                }
            }
        }
    }

    /**
     * The columns the class empties with ->clear(), as keys.
     *
     * @param  Class_  $class
     * @return array<string, true>
     */
    private static function clearedColumnsOf(Class_ $class): array
    {
        $columns = [];

        foreach (TreeFile::findIn($class->stmts, self::isColumnClear(...)) as $call) {
            if ($call instanceof MethodCall && $call->var instanceof PropertyFetch && $call->var->name instanceof Identifier) {
                $columns[$call->var->name->toString()] = true;
            }
        }

        return $columns;
    }

    /**
     * Whether the node is $x->column->clear().
     */
    private static function isColumnClear(mixed $node): bool
    {
        return $node instanceof MethodCall && $node->name instanceof Identifier && $node->name->toString() === 'clear'
            && $node->args === [] && $node->var instanceof PropertyFetch;
    }

    /**
     * Whether the node is an item of a casts() array.
     */
    private static function isCastItem(mixed $node): bool
    {
        return $node instanceof ArrayItem;
    }

    /**
     * Turns Option::class, OptionCast::class or Option::asCast(...) into its ClearableOption form; false when the item
     * casts some other way.
     */
    private static function castToClearable(ArrayItem $item): bool
    {
        $value = $item->value;
        $class = $value instanceof ClassConstFetch || $value instanceof StaticCall ? $value->class : null;
        $isOptionCast = $class instanceof Name && in_array($class->getLast(), ['Option', 'OptionCast'], true);

        if (! $isOptionCast) {
            return false;
        }

        $value->class = new Name('ClearableOption');

        return true;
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
                        'null written to an Option column becomes clear()',
                        new OptionClearWriter(),
                        [
                            'tests/Fixtures/RefactorTools/OptionClears/Link.php',
                        ],
                    ),
                ];
            }
        };
    }
}
