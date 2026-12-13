<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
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
 * Moves the constant values a model's static create() gives a new row (an empty text, a number, a switch, an empty list,
 * an enum case) into the model's own $attributes, leaving a model that already declares them for a user; run as
 * php tools/refactor model-attribute-defaults --in=domain/Tasks [--apply].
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
     * @return array<int, array{int, string}>
     */
    private function editsOf(Class_ $class, string $code): array
    {
        $create = $class->getMethod('create');

        $isStaticCreate = $create !== null && $create->isStatic() && $create->stmts !== null;

        if (! $this->isModel($class) || ! $isStaticCreate || $this->declaresAttributes($class)) {
            return [];
        }

        $defaults = $this->defaultsIn($create->stmts, $code);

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

        $firstMethod = $class->getMethods()[0];
        $insertAt = $this->startOf($firstMethod, $code);

        $edits[$insertAt] = [
            $insertAt,
            $this->propertyText($defaults),
        ];

        return $edits;
    }

    /**
     * The constant assignments to the new row made in create(), each with its column and its default's text.
     *
     * @param  list<Node\Stmt>  $statements  create()'s statements
     * @return list<array{Expression, string, string}>
     */
    private function defaultsIn(array $statements, string $code): array
    {
        $item = $this->newItemName($statements);
        $defaults = [];

        foreach ($statements as $statement) {
            $assign = $statement instanceof Expression ? $statement->expr : null;

            $isItemColumn = $assign instanceof Assign
                && $assign->var instanceof PropertyFetch
                && $assign->var->var instanceof Variable
                && $assign->var->var->name === $item
                && $assign->var->name instanceof Identifier;

            if (! $isItemColumn || ! $this->isConstant($assign->expr)) {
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
    private function newItemName(array $statements): string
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
     * @return bool
     */
    private function isConstant(Node $value): bool
    {
        return $value instanceof String_
            || $value instanceof Int_
            || ($value instanceof ConstFetch && in_array($value->name->toLowerString(), ['true', 'false'], true))
            || ($value instanceof Array_ && $value->items === [])
            || ($value instanceof ClassConstFetch && $value->class instanceof Name && $value->name instanceof Identifier);
    }

    /**
     * The default as its row holds it: an enum case by its value.
     */
    private function defaultText(Node $value, string $code): string
    {
        $text = substr($code, $value->getStartFilePos(), $value->getEndFilePos() - $value->getStartFilePos() + 1);

        if ($value instanceof ClassConstFetch) {
            return $text.'->value';
        }

        return $text;
    }

    /**
     * @param  list<array{Expression, string, string}>  $defaults
     * @return string
     */
    private function propertyText(array $defaults): string
    {
        $lines = array_map(static fn (array $default): string => "        '{$default[1]}' => {$default[2]},", $defaults);
        $entries = implode("\n", $lines);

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
     * Where the method's text begins, its doc comment included, at the start of its line.
     */
    private function startOf(ClassMethod $method, string $code): int
    {
        $comment = $method->getDocComment();
        $start = $comment === null ? $method->getStartFilePos() : $comment->getStartFilePos();

        return strrpos(substr($code, 0, $start), "\n") + 1;
    }

    /**
     * @return bool
     */
    private function isModel(Class_ $class): bool
    {
        return $class->extends !== null && in_array($class->extends->getLast(), self::MODEL_BASES, true);
    }

    /**
     * @return bool
     */
    private function declaresAttributes(Class_ $class): bool
    {
        return $class->getProperty('attributes') !== null;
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
                        'the constant values of a new row move into $attributes',
                        new ModelAttributeDefaultWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ModelAttributeDefaults/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
