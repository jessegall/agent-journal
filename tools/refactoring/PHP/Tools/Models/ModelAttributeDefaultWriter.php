<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Float_;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what ModelCreateDefaultValidator finds: moves the fixed values a model's static create() gives a new row (a
 * text, a number, a switch, an empty list) into the model's own $attributes, adding to the list it declares already; a
 * column the list names already is left for a user. Run as php tools/refactor model-attribute-defaults [--apply].
 */
final class ModelAttributeDefaultWriter extends RefactorTool
{
    private const array MODEL_BASES = [
        'RootModel',
        'ChildModel',
        'Model',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->moveDefaults(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function moveDefaults(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            $code = $file->code;
            $edits = [];

            foreach (new NodeFinder()->findInstanceOf($file->statements, Class_::class) as $class) {
                $edits += $this->editsOf($class, $code);
            }

            if ($edits === []) {
                continue;
            }

            krsort($edits);

            foreach ($edits as $start => [$end, $text]) {
                $code = substr($code, 0, $start).$text.substr($code, $end);
            }

            $file->rewriteText($code);
        }
    }

    /**
     * The text edits of one model, by their start: each default's line taken out of create(), and the $attributes
     * property put before the class's first method.
     *
     * @param  Class_  $class
     * @param  string  $code
     * @return array<int, array{int, string}>
     */
    private function editsOf(Class_ $class, string $code): array
    {
        $create = $class->getMethod('create');

        $declared = self::declaredColumnsOf($class);

        $defaults = array_values(array_filter(
            $this->defaultsIn(self::fixedDefaultsOf($class), $code),
            static fn (array $default): bool => ! in_array($default[1], $declared, true),
        ));

        if ($defaults === []) {
            return [];
        }

        $edits = [];

        foreach ($defaults as [$statement]) {
            $lineStart = strrpos(substr($code, 0, $statement->getStartFilePos()), "\n") + 1;

            $edits[$lineStart] = [
                $statement->getEndFilePos() + 2,
                '',
            ];
        }

        $list = self::attributeListOf($class);

        if ($list !== null) {
            $insertAt = strrpos(substr($code, 0, $list->getEndFilePos()), "\n") + 1;

            $edits[$insertAt] = [
                $insertAt,
                $this->entriesText($defaults)."\n",
            ];

            return $edits;
        }

        $firstMethod = $class->getMethods()[0];
        $insertAt = $this->startOf($firstMethod, $code);

        $edits[$insertAt] = [
            $insertAt,
            $this->propertyText($defaults),
        ];

        return $edits;
    }

    /**
     * The assignments of a fixed value to a column of the new row in the model's static create(); none for a class that
     * is no model or has no such method.
     *
     * @param  Class_  $class
     * @return list<Expression>
     */
    public static function fixedDefaultsOf(Class_ $class): array
    {
        $create = $class->getMethod('create');
        $isStaticCreate = $create !== null && $create->isStatic() && $create->stmts !== null;

        if (! self::isModel($class) || ! $isStaticCreate) {
            return [];
        }

        $item = self::newItemName($create->stmts);
        $found = [];

        foreach ($create->stmts as $statement) {
            $assign = $statement instanceof Expression ? $statement->expr : null;

            $isItemColumn = $assign instanceof Assign
                && $assign->var instanceof PropertyFetch
                && $assign->var->var instanceof Variable
                && $assign->var->var->name === $item
                && $assign->var->name instanceof Identifier;

            if ($isItemColumn && self::isConstant($assign->expr)) {
                $found[] = $statement;
            }
        }

        return $found;
    }

    /**
     * The list the model's $attributes holds; none while it declares none.
     */
    private static function attributeListOf(Class_ $class): Array_|null
    {
        $default = $class->getProperty('attributes')?->props[0]->default;

        if ($default instanceof Array_) {
            return $default;
        }

        return null;
    }

    /**
     * The columns the model's $attributes names already.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function declaredColumnsOf(Class_ $class): array
    {
        $columns = [];

        foreach (self::attributeListOf($class)?->items ?? [] as $item) {
            if ($item->key instanceof String_) {
                $columns[] = $item->key->value;
            }
        }

        return $columns;
    }

    /**
     * Each fixed default with its column and its value's text.
     *
     * @param  list<Expression>  $statements
     * @param  string  $code
     * @return list<array{Expression, string, string}>
     */
    private function defaultsIn(array $statements, string $code): array
    {
        $defaults = [];

        foreach ($statements as $statement) {
            $assign = $statement->expr;

            if (! $assign instanceof Assign || ! $assign->var instanceof PropertyFetch || ! $assign->var->name instanceof Identifier) {
                continue;
            }

            $defaults[] = [
                $statement,
                $assign->var->name->toString(),
                $this->defaultText($assign->expr, $code),
            ];
        }

        return $defaults;
    }

    /**
     * The name of the variable create() makes its row in with new self().
     *
     * @param  list<Node\Stmt>  $statements
     * @return string
     */
    private static function newItemName(array $statements): string
    {
        foreach (new NodeFinder()->findInstanceOf($statements, Assign::class) as $assign) {
            $isNewSelf = $assign->expr instanceof New_
                && $assign->expr->class instanceof Name
                && $assign->expr->class->toString() === 'self';

            if ($isNewSelf && $assign->var instanceof Variable && is_string($assign->var->name)) {
                return $assign->var->name;
            }
        }

        return '';
    }

    /**
     * @param  Node  $value
     * @return bool
     */
    private static function isConstant(Node $value): bool
    {
        return $value instanceof String_
            || $value instanceof Int_
            || $value instanceof Float_
            || ($value instanceof ConstFetch && in_array($value->name->toLowerString(), ['true', 'false'], true))
            || ($value instanceof Array_ && $value->items === []);
    }

    /**
     * The default as the code writes it.
     */
    private function defaultText(Node $value, string $code): string
    {
        return substr($code, $value->getStartFilePos(), $value->getEndFilePos() - $value->getStartFilePos() + 1);
    }

    /**
     * @param  list<array{Expression, string, string}>  $defaults
     * @return string
     */
    private function propertyText(array $defaults): string
    {
        $entries = $this->entriesText($defaults);

        return <<<PHP
                /**
                 * The values a new row starts with.
                 *
                 * @var array<string, mixed>
                 */
                protected \$attributes = [
            {$entries}
                ];


            PHP;
    }

    /**
     * The defaults as entries of the $attributes list, one to a line.
     *
     * @param  list<array{Expression, string, string}>  $defaults
     * @return string
     */
    private function entriesText(array $defaults): string
    {
        $lines = array_map(static fn (array $default): string => "        '{$default[1]}' => {$default[2]},", $defaults);

        return implode("\n", $lines);
    }

    /**
     * Where the method's text begins, its doc comment included, at the start of its line.
     */
    private function startOf(ClassMethod $method, string $code): int
    {
        $comment = $method->getDocComment();
        $start = $comment === null ? $method->getStartFilePos() : $comment->getStartFilePos();

        return strrpos(substr($code, 0, $start), "\n") + 1;
    }

    /**
     * @param  Class_  $class
     * @return bool
     */
    private static function isModel(Class_ $class): bool
    {
        return $class->extends !== null && in_array($class->extends->getLast(), self::MODEL_BASES, true);
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a model whose create() gives a new row an empty text, a switch and an enum case.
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
                        'the fixed values of a new row move into $attributes, also into one it declares; an enum case stays',
                        new ModelAttributeDefaultWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ModelAttributeDefaults/Shelf.php',
                            'tests/Fixtures/RefactorTools/ModelAttributeDefaults/Crate.php',
                        ],
                    ),
                ];
            }
        };
    }
}
