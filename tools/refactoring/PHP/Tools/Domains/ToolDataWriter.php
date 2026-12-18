<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use Override;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Domains\ToolDataValidator;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Has each MCP tool build its Data with XData::from($request), moving a reading of renamed or converted arguments into
 * the Data's fromTool(). A Data built from more than the request, such as a service or a query, is left as written.
 */
final class ToolDataWriter extends RefactorTool
{
    /**
     * The request reads that give an argument as it came, which ::from() of the request gives alike.
     */
    private const array PLAIN_READS = [
        'get',
        'input',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->buildFromRequests(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Rewrites each value class a tool builds from its request with from() or validateAndCreate().
     */
    private function buildFromRequests(CodebaseTree $tree): void
    {
        foreach ($tree->files(['Laravel\\Mcp\\Request']) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                foreach (ToolDataValidator::handBuiltIn($class) as [$method, $build]) {
                    $isArrayBuild = $build instanceof StaticCall && $build->name instanceof Identifier
                        && in_array($build->name->toString(), ['from', 'validateAndCreate'], true);

                    if ($isArrayBuild) {
                        $this->rewriteCall($tree, $file, $method, $build);
                    }
                }
            }
        }
    }

    /**
     * Rewrites one build of a Data as ::from($request), moving its reading into the Data's fromTool() when the keys
     * are not the tool's own arguments.
     */
    private function rewriteCall(CodebaseTree $tree, TreeFile $file, ClassMethod $method, StaticCall $call): void
    {
        $argument = $call->getArgs()[0]->value ?? null;
        $locals = [];
        $source = $argument instanceof Variable ? self::assignedValueOf($method, $argument, $locals) : $argument;
        $isWhole = self::isWholeRequest($source);
        $values = $source instanceof Array_ ? self::requestValuesOf($method, $source, $locals) : null;

        if (! $isWhole && $values === null) {
            fwrite(STDERR, "{$file->path}:{$call->getStartLine()}\tthe Data is built from more than the request: left as written\n");

            return;
        }

        if (! $isWhole && ! self::areToolArguments($values)) {
            $moved = $call->class instanceof Name && $this->addFromTool($tree, $call->class, $values);

            if (! $moved) {
                fwrite(STDERR, "{$file->path}:{$call->getStartLine()}\tthe Data's file is not in the tree or has its own fromTool(): left as written\n");

                return;
            }
        }

        $call->name = new Identifier('from');
        $call->args = [new Arg(new Variable('request'))];

        self::dropUnusedLocals($method, $locals);

        $file->markChanged();
    }

    /**
     * The value assigned to the variable once in the method before it is read, noting its statement; none otherwise.
     *
     * @param  ClassMethod  $method
     * @param  Variable  $variable
     * @param  list<Stmt>  $locals
     * @return Expr|null
     */
    private static function assignedValueOf(ClassMethod $method, Variable $variable, array &$locals): Expr|null
    {
        foreach ($method->stmts ?? [] as $statement) {
            $isAssign = $statement instanceof Stmt\Expression && $statement->expr instanceof Assign
                && $statement->expr->var instanceof Variable && $statement->expr->var->name === $variable->name;

            if ($isAssign) {
                $locals[] = $statement;

                return $statement->expr->expr;
            }
        }

        return null;
    }

    /**
     * Whether the value hands on the tool's arguments whole: $request->only([...]) or $request->all().
     */
    private static function isWholeRequest(Expr|null $value = null): bool
    {
        return $value instanceof MethodCall && $value->var instanceof Variable && $value->var->name === 'request'
            && $value->name instanceof Identifier && in_array($value->name->toString(), ['only', 'all'], true);
    }

    /**
     * The array's values by their keys, each read from the request alone; none when a key is not a string or a value
     * reads anything besides the request.
     *
     * @param  ClassMethod  $method
     * @param  Array_  $array
     * @param  list<Stmt>  $locals
     * @return array<string, Expr>|null
     */
    private static function requestValuesOf(ClassMethod $method, Array_ $array, array &$locals): array|null
    {
        $values = [];

        foreach ($array->items as $item) {
            $value = $item->value instanceof Variable ? self::assignedValueOf($method, $item->value, $locals) : $item->value;

            if (! $item->key instanceof String_ || $value === null || ! self::readsRequestAlone($value)) {
                return null;
            }

            $values[$item->key->value] = $value;
        }

        return $values;
    }

    /**
     * Whether every variable the value reads is the request.
     */
    private static function readsRequestAlone(Expr $value): bool
    {
        $finder = new NodeFinder();
        $others = $finder->findFirst($value, static fn (Node $node): bool => $node instanceof Variable && $node->name !== 'request');

        return $others === null && $finder->findFirst($value, static fn (Node $node): bool => $node instanceof Variable) !== null;
    }

    /**
     * Whether each value is the tool's argument of its key, as it came.
     *
     * @param  array<string, Expr>  $values
     * @return bool
     */
    private static function areToolArguments(array $values): bool
    {
        foreach ($values as $key => $value) {
            if (self::argumentNameOf($value) !== $key) {
                return false;
            }
        }

        return $values !== [];
    }

    /**
     * The argument the value reads as it came: $request->get('x'), $request->input('x') or
     * $request->string('x')->toString(); none for any other read.
     */
    private static function argumentNameOf(Expr $value): string|null
    {
        $isText = $value instanceof MethodCall && $value->name instanceof Identifier && $value->name->toString() === 'toString'
            && $value->var instanceof MethodCall && $value->var->name instanceof Identifier && $value->var->name->toString() === 'string';

        $read = $isText ? $value->var : $value;

        $isPlain = $read instanceof MethodCall && $read->var instanceof Variable && $read->var->name === 'request'
            && $read->name instanceof Identifier && ($isText || in_array($read->name->toString(), self::PLAIN_READS, true));

        $key = $isPlain ? ($read->getArgs()[0]->value ?? null) : null;

        if ($key instanceof String_) {
            return $key->value;
        }

        return null;
    }

    /**
     * Adds to the Data a fromTool() that reads the values from the request; whether it could.
     *
     * @param  CodebaseTree  $tree
     * @param  Name  $dataName
     * @param  array<string, Expr>  $values
     * @return bool
     */
    private function addFromTool(CodebaseTree $tree, Name $dataName, array $values): bool
    {
        $dataClass = $dataName->getAttribute('resolvedName', $dataName)->toString();

        foreach ($tree->files($dataName->getLast()) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                if ($class->namespacedName?->toString() !== $dataClass || $class->getMethod('fromTool') !== null) {
                    continue;
                }

                $items = [];

                foreach ($values as $key => $value) {
                    $items[] = new Node\ArrayItem(self::freshCopyOf($value), new String_($key));
                }

                $create = new StaticCall(new Name('self'), 'validateAndCreate', [new Arg(new Array_($items, ['kind' => Array_::KIND_SHORT]))]);

                $method = new ClassMethod('fromTool', [
                    'flags' => Modifiers::PUBLIC | Modifiers::STATIC,
                    'params' => [
                        new Param(new Variable('request'), null, new Name('Request')),
                    ],
                    'returnType' => new Identifier('static'),
                    'stmts' => [
                        new Stmt\Return_($create),
                    ],
                ]);

                $method->setDocComment(new Doc("/**\n     * The value class built from the tool's arguments, read its own way and checked by its rules.\n     */"));

                $class->stmts[] = $method;

                $file->import('Laravel\\Mcp\\Request');

                $file->markChanged();

                return true;
            }
        }

        return false;
    }

    /**
     * A deep copy of the value with no places in a file, so it prints afresh where it moves to.
     */
    private static function freshCopyOf(Expr $value): Expr
    {
        $traverser = new NodeTraverser(new class extends NodeVisitorAbstract
        {
            /**
             * The node copied with its places in the file left out.
             */
            #[Override]
            public function enterNode(Node $node): Node
            {
                $copy = clone $node;

                $copy->setAttributes([]);

                return $copy;
            }
        });

        /** @var array{Expr} $copies the visitor gives back a clone of each node, of the same class */
        $copies = $traverser->traverse([$value]);

        return $copies[0];
    }

    /**
     * Drops each noted assignment whose variable the method no longer reads.
     *
     * @param  ClassMethod  $method
     * @param  list<Stmt>  $locals
     */
    private static function dropUnusedLocals(ClassMethod $method, array $locals): void
    {
        $finder = new NodeFinder();

        foreach ($locals as $local) {
            /** @var Stmt\Expression $local */
            $name = $local->expr instanceof Assign && $local->expr->var instanceof Variable ? $local->expr->var->name : null;
            $reads = $finder->find($method->stmts ?? [], static fn (Node $node): bool => $node instanceof Variable && $node->name === $name);

            if (count($reads) <= 1) {
                $method->stmts = array_values(array_filter($method->stmts ?? [], static fn (Stmt $statement): bool => $statement !== $local));
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: a tool hands the request on whole, or the Data reads it in its own fromTool().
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
                        'a tool builds its Data with ::from($request), the Data reading renamed arguments in fromTool()',
                        new ToolDataWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ToolData/CreateNoteTool.php',
                            'tests/Fixtures/RefactorTools/ToolData/CreateNoteData.php',
                            'tests/Fixtures/RefactorTools/ToolData/TagNoteTool.php',
                            'tests/Fixtures/RefactorTools/ToolData/TagNoteData.php',
                        ],
                    ),
                ];
            }
        };
    }
}
