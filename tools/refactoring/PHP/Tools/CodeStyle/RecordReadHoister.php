<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\LocalWriter;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\ValueChangeReader;

/**
 * Fixes the nested call the judge finds on a row read: a call made on `Model::query()->findOrFail($id)` in the same
 * expression gets the read as a local named after the model, `$inbox = Inbox::query()->findOrFail($inboxId);`, just
 * before its statement. Making the read's resource stays one expression. A read whose name the function already uses
 * is listed on the error output. Takes no arguments.
 */
final class RecordReadHoister extends RefactorTool
{
    /**
     * The query calls that read one row or fail.
     */
    private const array RECORD_READS = ['findOrFail', 'firstOrFail', 'sole'];

    /**
     * The call on a read that stays in its expression: the read's own resource.
     */
    private const string RESOURCE_CALL = 'asResource';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->hoistRecordReads(...)];
    }

    /**
     * Writes each row read a call is made on as a local before its statement.
     */
    private function hoistRecordReads(CodebaseTree $tree): void
    {
        foreach ($tree->nodesOf(MethodCall::class, self::RECORD_READS) as [$file, $call]) {
            $read = $call->var;
            $model = $read instanceof MethodCall ? self::modelOf($read) : null;
            $isResource = $call->name instanceof Identifier && $call->name->toString() === self::RESOURCE_CALL;

            if (! $read instanceof MethodCall || $model === null || $isResource) {
                continue;
            }

            $statement = LocalWriter::statementOf($read);
            $name = lcfirst($model);

            if ($statement === null || self::isConditional($read, $statement) || self::isNameTaken($read, $name) || ValueChangeReader::changesBetween(
                $statement,
                $read,
                $statement->getStartFilePos(),
                $read->getStartFilePos(),
            )) {
                fwrite(STDERR, "{$file->path}:{$read->getStartLine()}\tno free place for \${$name}: write it by hand\n");

                continue;
            }

            LocalWriter::writeLocal($statement, $read, $name);

            $file->markChanged();
        }
    }

    /**
     * Whether the read may run more than once or may be skipped.
     */
    private static function isConditional(Node $read, Node $statement): bool
    {
        if ($statement instanceof Node\Stmt\While_ || $statement instanceof Node\Stmt\For_
            || $statement instanceof Node\Stmt\Do_ || $statement instanceof Node\Stmt\Foreach_
            || $statement instanceof Node\Stmt\ElseIf_) {
            return true;
        }

        for ($node = $read->getAttribute('parent'); $node instanceof Node && $node !== $statement; $node = $node->getAttribute('parent')) {
            if ($node instanceof Node\Expr\Ternary || $node instanceof Node\Expr\Match_
                || $node instanceof Node\Expr\BinaryOp\BooleanAnd || $node instanceof Node\Expr\BinaryOp\BooleanOr
                || $node instanceof Node\Expr\BinaryOp\LogicalAnd || $node instanceof Node\Expr\BinaryOp\LogicalOr
                || $node instanceof Node\Expr\BinaryOp\Coalesce) {
                return true;
            }
        }

        return false;
    }

    /**
     * The short name of the model a row read reads, such as Inbox for Inbox::query()->findOrFail($id); none for a call
     * that is no row read.
     */
    private static function modelOf(MethodCall $read): string|null
    {
        $isRecordRead = $read->name instanceof Identifier && in_array($read->name->toString(), self::RECORD_READS, true);
        $query = $read->var;
        $isQuery = $query instanceof StaticCall && $query->name instanceof Identifier && $query->name->toString() === 'query';

        if (! $isRecordRead || ! $isQuery || ! $query->class instanceof Name) {
            return null;
        }

        return $query->class->getLast();
    }

    /**
     * Whether the function the read stands in already has a variable of the name.
     */
    private static function isNameTaken(Node $read, string $name): bool
    {
        $function = $read->getAttribute('parent');

        while ($function instanceof Node && ! $function instanceof FunctionLike) {
            $function = $function->getAttribute('parent');
        }

        if (! $function instanceof FunctionLike) {
            return true;
        }

        $variables = new NodeFinder()->findInstanceOf([$function], Variable::class);

        return array_any($variables, static fn (Variable $variable): bool => $variable->name === $name);
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: a call on a row read gets the read as a local, the read's resource and a taken name stay.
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
                        'a call on a row read gets the read as a local named after the model; the read\'s resource and a taken name stay',
                        new RecordReadHoister(),
                        ['tests/Fixtures/RefactorTools/RowReadLocals/ShelfReader.php'],
                    ),
                ];
            }
        };
    }
}
