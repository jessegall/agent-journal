<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Engine\Options\Option;
use Generator;
use Illuminate\Support\Str;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Models\ModelReadValidator;
use Tools\Refactoring\PHP\Steps\RenameMembersStep;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\RelationReadNamer;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Turns a read of a relation in a model into a relation with the read the relation API has for it, at the callers of the
 * method too; run relation-api after it. A read of the model's records, one with a closure or a local in its chain and
 * one the relation API does not have stay. Takes no arguments.
 */
final class RelationReadMover extends RefactorTool
{
    /**
     * The relation types that hold one record, whose API finds it without a scope.
     */
    private const array ONE_TYPES = [
        'HasOne',
        'MorphOne',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->renameOnlyReads(...),
            $this->moveReads(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Gives each public method that is only a read the name of the generated read, at its callers too.
     */
    private function renameOnlyReads(CodebaseTree $tree): void
    {
        $renames = [];

        foreach ($this->models($tree) as [, $class]) {
            foreach (Option::fromValue($class->namespacedName) as $owner) {
                array_push($renames, ...$this->onlyReadRenamesOf($class, $owner->toString()));
            }
        }

        if ($renames !== []) {
            new RenameMembersStep($renames, [], dirname(__DIR__, 5))($tree);
        }
    }

    /**
     * The renames of the class's methods that are nothing more than a generated read, each to that read's name.
     *
     * @param  Class_  $class
     * @param  string  $owner  the class's full name
     * @return list<list<string>>
     */
    private function onlyReadRenamesOf(Class_ $class, string $owner): array
    {
        $renames = [];

        foreach ($class->getMethods() as $method) {
            $read = $this->onlyReadOf($class, $method);
            $name = $method->name->toString();

            if ($read !== null && $read !== $name) {
                $renames[] = [
                    'method',
                    $owner,
                    $name,
                    $read,
                ];
            }
        }

        return $renames;
    }

    /**
     * Moves the chain of each read into a relation, reads it through the relation API, and drops a method that has the
     * name of its generated read.
     */
    private function moveReads(CodebaseTree $tree): void
    {
        foreach ($this->models($tree) as [$file, $class]) {
            foreach ($class->getMethods() as $method) {
                $isOnlyRead = $this->onlyReadOf($class, $method) === $method->name->toString();

                foreach (ModelReadValidator::readCallsIn($method) as $read) {
                    $this->moveRead($file, $class, $method, $read);
                }

                if ($isOnlyRead) {
                    $class->stmts = array_values(array_filter(
                        $class->stmts,
                        static fn (object $statement): bool => $statement !== $method,
                    ));
                }
            }
        }
    }

    /**
     * Every model of the codebase, with the file it is in.
     *
     * @param  CodebaseTree  $tree
     * @return Generator<array{TreeFile, Class_}>
     */
    private function models(CodebaseTree $tree): Generator
    {
        foreach ($tree->files(['extends']) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                if (ModelReadValidator::isModel($class)) {
                    yield [
                        $file,
                        $class,
                    ];
                }
            }
        }
    }

    /**
     * The name of the generated read a public method is nothing more than, passing on every value it takes.
     */
    private function onlyReadOf(Class_ $class, ClassMethod $method): string|null
    {
        $statements = $method->stmts ?? [];
        $returned = count($statements) === 1 && $statements[0] instanceof Return_ ? $statements[0]->expr : null;

        if (! $returned instanceof MethodCall || ! $method->isPublic() || $method->isStatic()) {
            return null;
        }

        foreach (ModelReadValidator::readCallsIn($method) as $read) {
            $relation = ModelReadValidator::relationCallOf($class, $read);
            $parameters = $relation === null ? null : $this->parametersOf($method, $read->var);
            $call = $parameters === null ? null : $this->generatedReadOf($class, $relation, $read, $parameters);
            $passesAll = $parameters !== null && count($parameters) === count($method->getParams());

            if ($call !== null && $passesAll && $call['replaced'] === $returned) {
                return $call['name'];
            }
        }

        return null;
    }

    /**
     * Puts the generated read in the read's place, and writes the relation it reads when the model does not have it.
     */
    private function moveRead(TreeFile $file, Class_ $class, ClassMethod $method, MethodCall $read): void
    {
        $relation = ModelReadValidator::relationCallOf($class, $read);
        $parameters = $relation === null ? null : $this->parametersOf($method, $read->var);
        $call = $parameters === null ? null : $this->generatedReadOf($class, $relation, $read, $parameters);

        if ($call === null) {
            return;
        }

        $arguments = array_map(
            static fn (Param $parameter): Arg => new Arg(new Variable(RelationApiWriter::parameterName($parameter))),
            $parameters,
        );

        if ($read->var !== $relation && $class->getMethod($call['relation']) === null) {
            $this->addRelation($class, $method, $relation, $read, $call['relation'], $parameters);
        }

        $file->replace($call['replaced'], new MethodCall(new Variable('this'), $call['name'], $arguments));
    }

    /**
     * The relation to read, the name of its generated read and the calls the read replaces; none for a read the
     * relation API does not have.
     *
     * @param  Class_  $class
     * @param  MethodCall  $relation
     * @param  MethodCall  $read
     * @param  list<Param>  $parameters
     * @return array{relation: string, name: string, replaced: MethodCall}|null
     */
    private function generatedReadOf(Class_ $class, MethodCall $relation, MethodCall $read, array $parameters): array|null
    {
        if (! $relation->name instanceof Identifier || ! $read->name instanceof Identifier) {
            return null;
        }

        $base = $relation->name->toString();
        $isPlain = $read->var === $relation;
        $returnType = $class->getMethod($base)?->returnType;
        $holdsOne = $returnType instanceof Name && in_array($returnType->getLast(), self::ONE_TYPES, true);

        if ($holdsOne && ! $isPlain) {
            return null;
        }

        $name = $isPlain ? $base : $this->relationNameOf($base, $read);
        $names = new RelationReadNamer($name, $parameters !== []);
        $record = Str::studly($name);
        $ids = $this->idsReadOf($read);
        $action = $read->name->toString();

        $generated = match (true) {
            $holdsOne && $action === 'option' => "find{$record}",
            $holdsOne && $action === 'firstOrFail' => "get{$record}",
            $action === 'exists' => $names->has(),
            $holdsOne => null,
            $action === 'get' => $names->records(),
            $action === 'option' => $names->first(),
            $action === 'count' => $names->count(),
            $ids !== null => $names->ids(),
            default => null,
        };

        if ($generated === null) {
            return null;
        }

        return [
            'relation' => $name,
            'name' => $generated,
            'replaced' => $ids ?? $read,
        ];
    }

    /**
     * The whole pluck('id')->values()->all() chain the read starts; none for any other read.
     */
    private function idsReadOf(MethodCall $read): MethodCall|null
    {
        $isPluck = $read->name instanceof Identifier && $read->name->toString() === 'pluck';
        $column = $isPluck && count($read->getArgs()) === 1 ? $read->getArgs()[0]->value : null;
        $values = $read->getAttribute('parent');
        $all = $values instanceof MethodCall ? $values->getAttribute('parent') : null;

        if (! $column instanceof String_ || $column->value !== 'id' || ! $all instanceof MethodCall) {
            return null;
        }

        $isList = $values->name instanceof Identifier && $values->name->toString() === 'values'
            && $all->name instanceof Identifier && $all->name->toString() === 'all';

        if ($isList) {
            return $all;
        }

        return null;
    }

    /**
     * The relation's name followed by the names of the scopes the chain calls on it.
     */
    private function relationNameOf(string $base, MethodCall $read): string
    {
        $scopes = [];
        $call = $read->var;

        while ($call instanceof MethodCall && ! $call->var instanceof Variable) {
            if ($call->name instanceof Identifier) {
                array_unshift($scopes, Str::studly($call->name->toString()));
            }

            $call = $call->var;
        }

        return implode([
            $base,
            ...$scopes,
        ]);
    }

    /**
     * The method's parameters the chain uses, in the method's order; none when it holds a closure or a local.
     *
     * @param  ClassMethod  $method
     * @param  Expr  $chain
     * @return list<Param>|null
     */
    private function parametersOf(ClassMethod $method, Expr $chain): array|null
    {
        $closures = TreeFile::findIn(
            $chain,
            static fn (object $node): bool => $node instanceof Closure || $node instanceof ArrowFunction,
        );

        $used = [];
        $hasVariableName = false;

        foreach (new NodeFinder()->findInstanceOf($chain, Variable::class) as $variable) {
            if (is_string($variable->name)) {
                $used[$variable->name] = true;
            } else {
                $hasVariableName = true;
            }
        }

        unset($used['this']);

        $parameters = [];

        foreach ($method->getParams() as $parameter) {
            $name = RelationApiWriter::parameterName($parameter);

            if (isset($used[$name])) {
                $parameters[] = $parameter;

                unset($used[$name]);
            }
        }

        if ($closures === [] && $used === [] && ! $hasVariableName) {
            return $parameters;
        }

        return null;
    }

    /**
     * Writes the chain before the read as a relation, after the relation it starts at.
     *
     * @param  Class_  $class
     * @param  ClassMethod  $method
     * @param  MethodCall  $relation
     * @param  MethodCall  $read
     * @param  string  $name
     * @param  list<Param>  $parameters
     */
    private function addRelation(
        Class_ $class,
        ClassMethod $method,
        MethodCall $relation,
        MethodCall $read,
        string $name,
        array $parameters,
    ): void {
        if (! $relation->name instanceof Identifier) {
            return;
        }

        $base = $class->getMethod($relation->name->toString());
        $position = array_search($base, $class->stmts, true);

        if ($base === null || ! is_int($position)) {
            return;
        }

        $added = new ClassMethod($name, [
            'flags' => Modifiers::PUBLIC,
            'params' => array_map(static fn (Param $parameter): Param => clone $parameter, $parameters),
            'returnType' => $base->returnType,
            'stmts' => [
                new Return_($read->var),
            ],
        ]);

        $added->setDocComment(new Doc($this->commentOf($method, $base, $relation, $read, $parameters)));

        array_splice($class->stmts, $position + 1, 0, [$added]);
    }

    /**
     * The doc comment of the new relation: the records it keeps, its values and what it returns.
     *
     * @param  ClassMethod  $method
     * @param  ClassMethod  $base
     * @param  MethodCall  $relation
     * @param  MethodCall  $read
     * @param  list<Param>  $parameters
     * @return string
     */
    private function commentOf(
        ClassMethod $method,
        ClassMethod $base,
        MethodCall $relation,
        MethodCall $read,
        array $parameters,
    ): string {
        $printer = new Standard();
        $scopes = Str::after($printer->prettyPrintExpr($read->var), $printer->prettyPrintExpr($relation).'->');
        $tags = RelationApiWriter::parameterTags($method, $parameters);

        $baseComment = $base->getDocComment();

        if ($baseComment !== null && preg_match('/@return\s.*/', $baseComment->getText(), $returned) === 1) {
            $tags[] = trim($returned[0]);
        }

        $written = [
            self::commentLineOf("The records of {$base->name->toString()}() that {$scopes} keeps."),
        ];

        if ($tags !== []) {
            $written[] = '     *';

            array_push($written, ...array_map(self::commentLineOf(...), $tags));
        }

        return implode("\n", ['/**', ...$written, '     */']);
    }

    /**
     * One line of a doc comment, without trailing spaces.
     */
    private static function commentLineOf(string $line): string
    {
        return rtrim("     * {$line}");
    }

    // ----------[ Tests ]----------

    /**
     * A read of a scoped relation becomes a relation and its generated read, at the callers of the method too.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * The folder.
             */
            private const string FOLDER = 'tests/Fixtures/RefactorTools/RelationReads';

            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'A chain before a read becomes a relation; a closure, a local and a finder of the model stay.',
                        new RelationReadMover(),
                        [
                            self::FOLDER.'/Shelf.php',
                            self::FOLDER.'/ShelfReader.php',
                        ],
                    ),
                ];
            }
        };
    }
}
