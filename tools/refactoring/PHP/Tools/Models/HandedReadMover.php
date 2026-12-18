<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Database\Eloquent\Model;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\HandedRead;
use Tests\Architecture\Support\HandedReadReader;
use Tests\Architecture\Support\NodeComparer;
use Tests\Architecture\Support\ScopeMethodReader;
use Tests\Support\ScanCache\NodeIndex;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\ConstructorParameterRemover;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeTypeReader;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Fixes what CheckedRecordsValidator finds in a command handler: a read of a model's records kept in a local and handed
 * to a method the model declares moves into that method, which reads it into the parameter's name, and the parameter
 * and its argument go. The read is written with the method's own parameters for the values the call hands in, and $this
 * for the record the call is made on. A read that takes a value the method is not handed, that does not stand right
 * before the call, whose local is used again, or whose method another call hands that argument, is listed. Takes no
 * arguments.
 */
final class HandedReadMover extends RefactorTool
{
    /**
     * The words of the files that can hold a command handler.
     */
    private const array MENTIONS = [
        'extends CommandHandler',
    ];

    /**
     * The attribute a copied class name carries with the full name the model's file imports for it.
     */
    private const string IMPORTED = 'handedReadImport';

    /**
     * The name of the record a method of a model runs on.
     */
    private const string OBJECT_VARIABLE = 'this';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->moveReads(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Moves each read a handler hands to a method of its model into that method.
     */
    private function moveReads(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);

        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach ($file->nodesOf(Class_::class) as $handler) {
                $name = $handler->namespacedName?->toString();

                if ($name === null || ! $types->isBelow($name, CommandHandler::class)) {
                    continue;
                }

                foreach ($handler->getMethods() as $method) {
                    self::moveReadsOf($tree, $types, $file, $method);
                }
            }
        }
    }

    /**
     * Moves each read the handler's method hands to a method of its model, the last first, so reads that stand one
     * after another before their call each come to stand right before it.
     */
    private static function moveReadsOf(CodebaseTree $tree, TypeFamilyIndex $types, TreeFile $file, ClassMethod $handle): void
    {
        $reads = HandedReadReader::readsIn($handle, self::startsQuery($tree, $types, ?));

        foreach (array_reverse($reads) as $read) {
            $call = HandedReadReader::handingCallOf($handle, $read, $reads, self::declaresMethod($tree, ?, ?));

            if ($call !== null) {
                self::moveRead($tree, $file, $handle, $read, $call);

                NodeIndex::forgetLayouts();
            }
        }
    }

    /**
     * Moves the read into the model's method, or lists why it stays.
     */
    private static function moveRead(CodebaseTree $tree, TreeFile $file, ClassMethod $handle, HandedRead $read, MethodCall|StaticCall $call): void
    {
        $line = $read->assign->getStartLine();
        $target = self::targetOf($tree, $read, $call);
        $position = (int) HandedReadReader::argumentOf($call, $read->variable);
        $parameter = $target === null ? null : self::parameterOf($target, $call, $position);
        $modelFile = $tree->declaringFileOf($read->model);
        $reason = self::refusalOf($tree, $handle, $read, $call, $target, $parameter);
        $isMovable = $reason->isEmpty() && $target !== null && $parameter !== null && $modelFile !== null;
        $copy = $isMovable ? self::readCopyOf($read, $call, $target, $parameter, $modelFile) : null;

        if ($reason->isDefined() || $copy === null) {
            $why = $reason->getOrElse('the read takes a value the model\'s method is not handed');

            fwrite(STDERR, "by hand: {$file->path}:{$line}: {$why}\n");

            return;
        }

        $name = RelationApiWriter::parameterName($parameter);
        $statement = $read->assign->getAttribute('parent');
        $parameterPosition = (int) array_search($parameter, $target->params, true);

        $handle->stmts = array_values(array_filter($handle->stmts ?? [], self::isNotNode(?, $statement)));

        array_splice($call->args, $position, 1);

        array_splice($target->params, $parameterPosition, 1);

        ConstructorParameterRemover::dropParameterTag($target, $name);

        array_unshift($target->stmts, new Expression(new Assign(new Variable($name), $copy)));

        $modelFile->importAll(self::importsOf($copy));

        $file->markChanged();

        $modelFile->markChanged();
    }

    /**
     * Why the read stays in the handler; none when it can move.
     *
     * @param  CodebaseTree  $tree
     * @param  ClassMethod  $handle
     * @param  HandedRead  $read
     * @param  MethodCall|StaticCall  $call
     * @param  ClassMethod|null  $target
     * @param  Param|null  $parameter
     * @return Option<string>
     */
    private static function refusalOf(
        CodebaseTree $tree,
        ClassMethod $handle,
        HandedRead $read,
        MethodCall|StaticCall $call,
        ClassMethod|null $target,
        Param|null $parameter,
    ): Option {
        return match (true) {
            $target === null, $target->stmts === null => new Some('the model\'s method is not declared with a body in its own class'),
            $call instanceof StaticCall !== $target->isStatic() => new Some('the call and the model\'s method differ in being static'),
            $parameter === null => new Some('the model\'s method takes the local in a way the tool cannot follow'),
            self::usesOf($handle, $read->variable) !== 2 => new Some('the handler uses the local beside the call'),
            ! self::standsRightBefore($handle, $read, $call) => new Some('the read does not stand right before the call'),
            self::spreadsArguments($call) => new Some('the call spreads its arguments'),
            self::readsHandler($read) => new Some('the read uses the handler itself'),
            self::isHandedElsewhere($tree, $target, $call, $parameter) => new Some('another call of the model\'s method hands that argument'),
            default => new None(),
        };
    }

    /**
     * The method of the model's own class the call reaches; null when the class does not declare it.
     */
    private static function targetOf(CodebaseTree $tree, HandedRead $read, MethodCall|StaticCall $call): ClassMethod|null
    {
        $model = $tree->classDeclaration($read->model);

        if (! $call->name instanceof Identifier) {
            return null;
        }

        $name = $call->name->toString();

        if ($model instanceof Class_) {
            return $model->getMethod($name);
        }

        return null;
    }

    /**
     * The parameter of the method the local fills: by its name, or at its place; null for one the tool cannot follow.
     */
    private static function parameterOf(ClassMethod $target, MethodCall|StaticCall $call, int $position): Param|null
    {
        $argument = $call->args[$position] ?? null;
        $name = $argument instanceof Arg ? $argument->name?->toString() : null;

        foreach ($target->params as $index => $parameter) {
            $isFilled = $name === null ? $index === $position : RelationApiWriter::parameterName($parameter) === $name;

            if ($isFilled && ! $parameter->variadic && $parameter->flags === 0) {
                return $parameter;
            }
        }

        return null;
    }

    /**
     * The read written for the model's method: self::query() for the model's query, each value the call hands in as the
     * parameter it fills, the record the call is made on as $this; null when it still takes a value the method lacks.
     */
    private static function readCopyOf(HandedRead $read, MethodCall|StaticCall $call, ClassMethod $target, Param $parameter, TreeFile $modelFile): Expr|null
    {
        $values = self::valuesHandedBy($call, $target, $read->variable);
        $start = HandedReadReader::startOf($read->assign->expr);
        $copy = $start === null ? null : self::copyOf($read->assign->expr, $values, $modelFile, $start);

        if (! $copy instanceof Expr || ! self::startsAtSelf($copy)) {
            return null;
        }

        $known = array_map(RelationApiWriter::parameterName(...), array_filter($target->params, self::isNotNode(?, $parameter)));

        if (! $target->isStatic()) {
            $known[] = self::OBJECT_VARIABLE;
        }

        foreach (TreeFile::findIn($copy, self::isVariable(...)) as $variable) {
            if ($variable instanceof Variable && ! in_array($variable->name, $known, true)) {
                return null;
            }
        }

        return $copy;
    }

    /**
     * Each value the call hands in beside the local, with the name of the parameter it fills, and the record a call on
     * one is made on as $this.
     *
     * @param  MethodCall|StaticCall  $call
     * @param  ClassMethod  $target
     * @param  string  $variable
     * @return list<array{Expr, string}>
     */
    private static function valuesHandedBy(MethodCall|StaticCall $call, ClassMethod $target, string $variable): array
    {
        $values = [];

        foreach ($call->args as $position => $argument) {
            $isLocal = $argument instanceof Arg && $argument->value instanceof Variable && $argument->value->name === $variable;
            $parameter = $argument instanceof Arg && ! $isLocal ? self::parameterOf($target, $call, $position) : null;

            if ($argument instanceof Arg && $parameter !== null) {
                $values[] = [
                    $argument->value,
                    RelationApiWriter::parameterName($parameter),
                ];
            }
        }

        if ($call instanceof MethodCall) {
            $values[] = [
                $call->var,
                self::OBJECT_VARIABLE,
            ];
        }

        return $values;
    }

    /**
     * A copy of the node without its place in the handler's file, each handed value as its parameter and each class
     * name as the model's file can write it.
     *
     * @param  Node  $node
     * @param  list<array{Expr, string}>  $values
     * @param  TreeFile  $modelFile
     * @param  StaticCall  $start  the static call the read's query starts at
     * @return Node
     */
    private static function copyOf(Node $node, array $values, TreeFile $modelFile, StaticCall $start): Node
    {
        foreach ($values as [$value, $name]) {
            if ($node instanceof Expr && NodeComparer::isSame($node, $value)) {
                return new Variable($name);
            }
        }

        if ($node instanceof Name) {
            return self::nameCopyOf($node, $modelFile);
        }

        if ($node === $start) {
            return self::queryCopyOf($start, $values, $modelFile);
        }

        $copy = clone $node;

        $copy->setAttributes([]);

        foreach ($copy->getSubNodeNames() as $copied) {
            $copy->{$copied} = self::nodeCopyOf($copy->{$copied}, $values, $modelFile, $start);
        }

        return $copy;
    }

    /**
     * A copy of a part of a node: a node, a list of them or a plain value.
     *
     * @param  mixed  $copied
     * @param  list<array{Expr, string}>  $values
     * @param  TreeFile  $modelFile
     * @param  StaticCall  $start
     * @return mixed
     */
    private static function nodeCopyOf(mixed $copied, array $values, TreeFile $modelFile, StaticCall $start): mixed
    {
        if ($copied instanceof Node) {
            return self::copyOf($copied, $values, $modelFile, $start);
        }

        if (is_array($copied)) {
            return array_map(self::nodeCopyOf(?, $values, $modelFile, $start), $copied);
        }

        return $copied;
    }

    /**
     * The start of the model's query as the model writes it: self::query(), and a scope called on the class as a step of
     * it.
     *
     * @param  StaticCall  $start
     * @param  list<array{Expr, string}>  $values
     * @param  TreeFile  $modelFile
     * @return Expr
     */
    private static function queryCopyOf(StaticCall $start, array $values, TreeFile $modelFile): Expr
    {
        $query = new StaticCall(new Name('self'), HandedReadReader::QUERY);
        $startName = $start->name;

        if (! $startName instanceof Identifier || $startName->toString() === HandedReadReader::QUERY) {
            return $query;
        }

        $name = $startName->toString();

        $arguments = array_map(self::nodeCopyOf(?, $values, $modelFile, $start), $start->args);

        return new MethodCall($query, $name, $arguments);
    }

    /**
     * A class name as the model's file writes it: its short name, imported when it lies in another namespace, or its
     * full name when another class takes that short name there. Self, static and parent stay as they are, which the
     * check for the handler itself refuses.
     */
    private static function nameCopyOf(Name $name, TreeFile $modelFile): Name
    {
        $parent = $name->getAttribute('parent');
        $isClass = ! $parent instanceof FuncCall && ! $parent instanceof ConstFetch && ! $name->isSpecialClassName();

        if (! $isClass) {
            return new Name($name->toString());
        }

        $full = CodebaseTree::resolvedNameOf($name);
        $short = ClassNameText::shortName($full);
        $imported = $modelFile->imports()[strtolower($short)] ?? $full;

        if ($imported !== $full) {
            return new FullyQualified($full);
        }

        if ($modelFile->sharesNamespaceWith($full)) {
            return new Name($short);
        }

        return new Name($short, [self::IMPORTED => $full]);
    }

    /**
     * The classes the copy names that the model's file imports for it.
     *
     * @param  Expr  $copy
     * @return list<string>
     */
    private static function importsOf(Expr $copy): array
    {
        $imports = [];

        foreach (TreeFile::findIn($copy, self::isImportedName(...)) as $name) {
            $imports[] = (string) $name->getAttribute(self::IMPORTED);
        }

        return $imports;
    }

    /**
     * Whether the copy's chain starts at self::query().
     */
    private static function startsAtSelf(Expr $copy): bool
    {
        $start = HandedReadReader::startOf($copy);

        return $start !== null && $start->class instanceof Name && $start->class->toString() === 'self';
    }

    /**
     * Whether the static call starts a query of a model in the tree: query() or one of its scopes.
     */
    private static function startsQuery(CodebaseTree $tree, TypeFamilyIndex $types, StaticCall $start): bool
    {
        $model = $start->class instanceof Name ? new Some(CodebaseTree::resolvedNameOf($start->class)) : new None();

        if ($model->isEmpty() || ! $types->isBelow($model->get(), Model::class) || ! $start->name instanceof Identifier) {
            return false;
        }

        $name = $start->name->toString();

        $scope = $tree->methodOf($model->get(), $name);

        return $name === HandedReadReader::QUERY || ($scope !== null && ScopeMethodReader::isMarkedScope($scope));
    }

    /**
     * Whether the model's own class declares the method.
     */
    private static function declaresMethod(CodebaseTree $tree, string $model, string $name): bool
    {
        return $tree->classDeclaration($model)?->getMethod($name) !== null;
    }

    /**
     * How often the handler's method names the local.
     */
    private static function usesOf(ClassMethod $handle, string $variable): int
    {
        return count(TreeFile::findIn($handle->stmts ?? [], self::isVariableNamed(?, $variable)));
    }

    /**
     * Whether the read's statement stands right before the statement that holds the call, both in the method's body.
     */
    private static function standsRightBefore(ClassMethod $handle, HandedRead $read, MethodCall|StaticCall $call): bool
    {
        $statement = $read->assign->getAttribute('parent');
        $statements = array_values($handle->stmts ?? []);
        $position = $statement instanceof Expression ? array_search($statement, $statements, true) : false;
        $next = $position === false ? null : ($statements[$position + 1] ?? null);

        return $next !== null && TreeFile::findIn($next, self::isNode(?, $call)) !== [];
    }

    /**
     * Whether the call spreads a list into its arguments.
     */
    private static function spreadsArguments(MethodCall|StaticCall $call): bool
    {
        foreach ($call->args as $argument) {
            if (! $argument instanceof Arg || $argument->unpack) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the read names the handler itself, through $this, self, static or parent.
     */
    private static function readsHandler(HandedRead $read): bool
    {
        return TreeFile::findIn($read->assign->expr, self::namesHandler(...)) !== [];
    }

    /**
     * Whether another call of a method of the name hands an argument at the parameter's place or after it, or by its
     * name; such a call cannot lose the argument.
     */
    private static function isHandedElsewhere(CodebaseTree $tree, ClassMethod $target, MethodCall|StaticCall $call, Param $parameter): bool
    {
        $name = $target->name->toString();
        $position = (int) array_search($parameter, $target->params, true);

        foreach ($tree->files([$name]) as $file) {
            foreach ($file->find(self::isCallNamed(?, $name)) as $other) {
                $isSecondCall = $other !== $call && self::canReach($other, $target);

                if ($isSecondCall && self::handsPosition($other, $position, RelationApiWriter::parameterName($parameter))) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether the call may reach the model's method: a static call only when it names the model, or self or static
     * inside it; a call on an object only a method of the record, as the tool cannot type its receiver.
     */
    private static function canReach(Node $call, ClassMethod $target): bool
    {
        if (! $call instanceof StaticCall) {
            return ! $target->isStatic() && self::canBeRecordOf($call, $target);
        }

        if (! $call->class instanceof Name) {
            return true;
        }

        $model = $target->getAttribute('parent');
        $modelName = $model instanceof Class_ ? $model->namespacedName?->toString() : null;
        $named = CodebaseTree::resolvedNameOf($call->class);
        $isSelfCall = in_array($call->class->toLowerString(), ['self', 'static'], true);

        return $named === $modelName || ($isSelfCall && $call->getAttribute('parent') !== null && self::standsIn($call, $model));
    }

    /**
     * Whether the call's receiver may be a record of the model: false only when its declared type is another class.
     */
    private static function canBeRecordOf(Node $call, ClassMethod $target): bool
    {
        $receiver = $call instanceof MethodCall ? $call->var : null;
        $class = self::classAround($call);

        $type = match (true) {
            $class === null => null,
            $receiver instanceof Variable && is_string($receiver->name) => TreeTypeReader::variableTypeOf($receiver->name, $call, $class),
            $receiver instanceof PropertyFetch => TreeTypeReader::propertyTypeOf($receiver, $class),
            default => null,
        };

        $model = $target->getAttribute('parent');
        $shortName = $model instanceof Class_ ? $model->name?->toString() : null;

        return $type === null || $shortName === null || str_ends_with('\\'.$type, '\\'.$shortName);
    }

    /**
     * The class the node stands in; null outside a class.
     */
    private static function classAround(Node $node): Class_|null
    {
        for ($parent = $node->getAttribute('parent'); $parent !== null; $parent = $parent->getAttribute('parent')) {
            if ($parent instanceof Class_) {
                return $parent;
            }
        }

        return null;
    }

    /**
     * Whether the node stands inside the class.
     */
    private static function standsIn(Node $node, mixed $class): bool
    {
        for ($parent = $node->getAttribute('parent'); $parent !== null; $parent = $parent->getAttribute('parent')) {
            if ($parent === $class) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the call hands an argument at the place or after it, by its name, or by spreading a list.
     */
    private static function handsPosition(Node $call, int $position, string $parameter): bool
    {
        $arguments = $call instanceof MethodCall || $call instanceof StaticCall || $call instanceof NullsafeMethodCall ? $call->args : [];

        foreach ($arguments as $location => $argument) {
            $isPositional = $argument instanceof Arg && $argument->name === null;
            $isNamed = $argument instanceof Arg && $argument->name?->toString() === $parameter;
            $isSpread = ! $argument instanceof Arg || $argument->unpack;

            if ($isNamed || $isSpread || ($isPositional && $location >= $position)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the node calls a method of the name.
     */
    private static function isCallNamed(Node $node, string $name): bool
    {
        $isCall = $node instanceof MethodCall || $node instanceof StaticCall || $node instanceof NullsafeMethodCall;

        return $isCall && $node->name instanceof Identifier && $node->name->toString() === $name;
    }

    /**
     * Whether the node names the class or the object around it.
     */
    private static function namesHandler(Node $node): bool
    {
        $isObjectVariable = $node instanceof Variable && $node->name === self::OBJECT_VARIABLE;

        return $isObjectVariable || ($node instanceof Name && $node->isSpecialClassName());
    }

    /**
     * Whether the node is a class name the model's file imports for the copy.
     */
    private static function isImportedName(Node $node): bool
    {
        return $node instanceof Name && $node->getAttribute(self::IMPORTED) !== null;
    }

    /**
     * Whether the node is a variable.
     */
    private static function isVariable(Node $node): bool
    {
        return $node instanceof Variable;
    }

    /**
     * Whether the node is the variable of the name.
     */
    private static function isVariableNamed(Node $node, string $name): bool
    {
        return $node instanceof Variable && $node->name === $name;
    }

    /**
     * Whether the node is the one given.
     */
    private static function isNode(Node $node, Node $given): bool
    {
        return $node === $given;
    }

    /**
     * Whether the value is another node than the one given.
     */
    private static function isNotNode(mixed $value, mixed $given): bool
    {
        return $value !== $given;
    }

    // ----------[ Tests ]----------

    /**
     * A read handed to the model moves into its method; one that takes a value the method lacks stays.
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
                        'A record a handler reads with a query or a scope and hands to its model is read by the model\'s method.',
                        new HandedReadMover(),
                        [
                            'tests/Fixtures/RefactorTools/HandedReads/Mark.php',
                            'tests/Fixtures/RefactorTools/HandedReads/MarkHandler.php',
                        ],
                    ),
                ];
            }
        };
    }
}
