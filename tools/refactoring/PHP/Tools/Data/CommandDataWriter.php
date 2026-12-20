<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use App\Engine\Data\CommandData;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Validation\ValidationException;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\UnionType;
use PhpParser\NodeFinder;
use PhpParser\PrettyPrinter\Standard;
use Spatie\LaravelData\Optional;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\KeyedBuildReader;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\ClassNameWriter;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\DocumentationComment;
use Tools\Refactoring\PHP\Support\NodeCopier;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeValueTypeReader;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Fixes what CommandDataValidator finds in from([...]): the values go to the Data's own new(...), in its order, by name
 * after one that is left out. A Data that a command takes gets its new(...) first, from its constructor.
 */
final class CommandDataWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeFactoryMethods(...),
            $this->makeWithNew(...),
            $this->makeItselfWithNew(...),
            $this->makeFromOneValue(...),
            $this->makeRefusedInside(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Gives each Data a command takes its own new(...), under the base that checks it.
     */
    #[AllowsEveryFile('it reads the constructor of every command')]
    private function writeFactoryMethods(CodebaseTree $tree): void
    {
        foreach (self::commandDataIn($tree) as $name) {
            $file = $tree->declaringFileOf($name);
            $class = $tree->classDeclaration($name);

            if ($file === null || ! $class instanceof Class_ || $class->extends?->getLast() !== class_basename(
                JournalData::class,
            )) {
                continue;
            }

            $constructor = $class->getMethod('__construct');

            if ($constructor === null || $class->getMethod('new') !== null) {
                fwrite(STDERR, "{$file->path}:{$class->getStartLine()}: give {$name} a new(...) by hand\n");

                continue;
            }

            $class->extends = ClassNameWriter::nameFor($file, CommandData::class);

            $factory = self::factoryMethodOf($constructor);

            ClassNameWriter::shortenNamesIn($file, $factory);

            $class->stmts = array_merge(...array_map(
                static fn (Stmt $member): array => $member === $constructor ? [$member, $factory] : [$member],
                $class->stmts,
            ));

            $file->markChanged();
        }
    }

    /**
     * The full names of the Data that the constructors of the commands take.
     *
     * @param  CodebaseTree  $tree
     * @return list<string>
     */
    private static function commandDataIn(CodebaseTree $tree): array
    {
        $isCommand = static fn (Class_ $class): bool => str_ends_with((string) $class->name, 'Command');
        $names = [];

        foreach ($tree->nodesOf(Class_::class, ['Command'], $isCommand) as [, $class]) {
            foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
                $isData = $parameter->type instanceof Name && str_ends_with($parameter->type->getLast(), 'Data');

                if ($isData) {
                    $toString = ($parameter->type->getAttribute('resolvedName') ?? $parameter->type)->toString();

                    $names[] = ltrim(
                        $toString,
                        '\\',
                    );
                }
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * The static new(...) that takes the values of the constructor, those that may be left out last, and checks them.
     */
    private static function factoryMethodOf(ClassMethod $constructor): ClassMethod
    {
        $comment = $constructor->getDocComment();
        $documented = $comment === null ? [] : DocumentationComment::parameterTypesOf($comment->getText());
        $required = [];
        $optional = [];
        $types = [];

        foreach ($constructor->params as $parameter) {
            $name = RelationApiWriter::parameterName($parameter);
            $option = self::heldTypeOf($documented[$name] ?? '-');

            foreach ($option as $held) {
                $optional[$name] = new Param(
                    new Variable($name),
                    new ConstFetch(new Name('null')),
                    self::optionalTypeOf($held),
                );

                $types[$name] = "{$held}|Option<{$held}>|null";
            }

            if ($option->isEmpty()) {
                $type = NodeCopier::copyOf($parameter->type);
                $default = self::defaultOf($parameter);
                $taken = new Param(new Variable($name), $default, $type);

                $default === null ? $required[$name] = $taken : $optional[$name] = $taken;

                $types[$name] = $documented[$name] ?? new Standard()->prettyPrint([$type]);
            }
        }

        $parameters = [...$required, ...$optional];
        $ordered = array_merge(array_fill_keys(array_keys($parameters), null), $types);
        $values = new FuncCall(new Name('get_defined_vars'));
        $made = new StaticCall(new Name('self'), 'validateAndCreate', [new Arg($values)]);

        $method = new ClassMethod('new', [
            'flags' => Modifiers::PUBLIC | Modifiers::STATIC,
            'params' => array_values($parameters),
            'returnType' => new Name('static'),
            'stmts' => [new Return_($made)],
        ]);

        $method->setDocComment(new Doc(self::commentOf($ordered)));

        return $method;
    }

    /**
     * The default of the value in new(...): its own, or a new Optional() for a value that may be left out.
     */
    private static function defaultOf(Param $parameter): Expr|null
    {
        if ($parameter->default !== null) {
            return NodeCopier::copyOf($parameter->default);
        }

        foreach (self::classNamesOf($parameter) as $name) {
            if ($name->getLast() === class_basename(Optional::class)) {
                return new New_(NodeCopier::copyOf($name));
            }
        }

        return null;
    }

    /**
     * The classes the type of the parameter names, alone or in a union.
     *
     * @param  Param  $parameter
     * @return list<Name>
     */
    private static function classNamesOf(Param $parameter): array
    {
        $types = $parameter->type instanceof UnionType ? $parameter->type->types : [$parameter->type];

        return array_values(array_filter($types, static fn (Node|null $type = null): bool => $type instanceof Name));
    }

    /**
     * The type an Option of the doc type holds; none for any other type.
     *
     * @param  string  $type
     * @return Option<string>
     */
    private static function heldTypeOf(string $type): Option
    {
        foreach (DocumentationComment::genericTypesOf("/** @var {$type} */") as $generic) {
            if ((string) $generic->type === 'Option' && (string) $generic === $type) {
                return new Some(trim((string) $generic->genericTypes[0], '()'));
            }
        }

        return new None();
    }

    /**
     * The native type of a value that may be given as it is, in an Option, or not at all.
     */
    private static function optionalTypeOf(string $held): UnionType
    {
        $types = [];

        foreach (explode('|', $held) as $written) {
            $name = trim((string) strtok($written, '<'));
            $isList = in_array($name, ['list', 'array'], true);
            $isBuiltIn = $isList || in_array($name, ['string', 'int', 'bool', 'float'], true);

            $types[] = $isBuiltIn ? new Identifier($isList ? 'array' : $name) : new Name($name);
        }

        return new UnionType([...$types, new Name('Option'), new Identifier('null')]);
    }

    /**
     * The doc comment of new(...): its parameters are named when the type of one says more than PHP can.
     *
     * @param  array<string, string>  $types
     * @return string
     */
    private static function commentOf(array $types): string
    {
        $comment = "/**\n * The values, checked by their rules.\n */";

        $saysMore = array_any(
            $types,
            static fn (string $type): bool => str_contains($type, '<') || str_contains($type, '{'),
        );

        if (! $saysMore) {
            return $comment;
        }

        $parameters = DocumentationComment::withParameters($comment, $types);

        return str_replace(' */', " * @return static\n */", $parameters);
    }

    /**
     * Writes new(...) in place of each from() of an array keyed by hand.
     */
    #[AllowsEveryFile('it reads the family of every class to find the Data of commands')]
    private function makeWithNew(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);

        foreach ($tree->files('::from(') as $file) {
            foreach (KeyedBuildReader::buildsIn($file->statements) as $build) {
                $class = KeyedBuildReader::classOf($build);

                if (! $types->isBelow($class, CommandData::class)) {
                    continue;
                }

                $method = $tree->classDeclaration($class)?->getMethod('new');

                if ($method === null) {
                    fwrite(STDERR, "{$file->path}:{$build->getStartLine()}: give {$class} a new(...) by hand\n");

                    continue;
                }

                $values = KeyedBuildReader::valuesOf($build);
                $taken = array_map(RelationApiWriter::parameterName(...), $method->params);
                $unknown = array_diff(array_keys($values), $taken);

                if ($unknown !== []) {
                    $keys = implode(', ', $unknown);

                    fwrite(STDERR, "{$file->path}:{$build->getStartLine()}: {$class} takes no {$keys}, fix by hand\n");

                    continue;
                }

                $arguments = self::argumentsOf($method, $values, $file, $types);

                $file->replace($build, new StaticCall(clone $build->class, new Identifier('new'), $arguments));
            }
        }
    }

    /**
     * Writes self::new(...) in place of each new self(...) a Data of a command makes itself with, as its parameters keep
     * their names.
     */
    #[AllowsEveryFile('it reads the family of every class to find the Data of commands')]
    private function makeItselfWithNew(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);

        foreach ($tree->nodesOf(Class_::class, ['new self(']) as [$file, $class]) {
            $name = $class->namespacedName?->toString();

            if ($name === null || $class->getMethod('new') === null || ! $types->isBelow($name, CommandData::class)) {
                continue;
            }

            foreach (new NodeFinder()->findInstanceOf($class->getMethods(), New_::class) as $made) {
                if ($made->class instanceof Name && $made->class->toLowerString() === 'self') {
                    $file->replace($made, new StaticCall(clone $made->class, new Identifier('new'), $made->args));
                }
            }
        }
    }

    /**
     * The values in the order of the method's parameters, by name after one that is left out and for a list of several.
     *
     * @param  ClassMethod  $method
     * @param  array<string, Expr>  $values
     * @param  TreeFile  $file
     * @param  TypeFamilyIndex  $types
     * @return list<Arg>
     */
    private static function argumentsOf(
        ClassMethod $method,
        array $values,
        TreeFile $file,
        TypeFamilyIndex $types,
    ): array {
        $arguments = [];
        $isNamed = false;

        foreach ($method->params as $parameter) {
            $name = RelationApiWriter::parameterName($parameter);

            if (! isset($values[$name])) {
                $isNamed = true;

                continue;
            }

            $takesName = $isNamed || $parameter->variadic;
            $value = self::typedValueOf($values[$name], $parameter, $file, $types);

            $arguments[] = new Arg($value, name: $takesName ? new Identifier($name) : null);
        }

        return $arguments;
    }

    /**
     * Writes the method each from() of one value stands for: new() for an empty array, the Data's own factory method for a value
     * of a class, and the checked one for an array worked out elsewhere. One of a request stays.
     */
    private function makeFromOneValue(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);
        $values = new TreeValueTypeReader($tree, $types);

        foreach ($tree->nodesOf(StaticCall::class, ['from']) as [$file, $call]) {
            $isFrom = $call->class instanceof Name && $call->name instanceof Identifier && $call->name->toString() === 'from';
            $class = $isFrom ? KeyedBuildReader::classOf($call) : null;

            if ($class === null || count($call->args) !== 1 || ! $types->isBelow($class, CommandData::class)) {
                continue;
            }

            $value = $call->getArgs()[0]->value;

            if ($value instanceof Array_ && $value->items === []) {
                $file->replace($call, new StaticCall(clone $call->class, new Identifier('new')));

                continue;
            }

            $type = match (true) {
                $value instanceof Array_ => null,
                $value instanceof ClassConstFetch && $value->class instanceof Name => CodebaseTree::resolvedNameOf(
                    $value->class,
                ),
                default => $values->typeOf($value),
            };

            foreach ($this->factoryNameFor($tree->classDeclaration($class), $type, $types) as $factory) {
                $file->replace($call, new StaticCall(clone $call->class, new Identifier($factory), $call->args));
            }
        }
    }

    /**
     * Makes a value a test expects to be refused inside the assertThrows(...) that expects it, in place of the local
     * made just before: the Data is checked where it is made.
     */
    private function makeRefusedInside(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);

        foreach ($tree->nodesOf(MethodCall::class, ['assertThrows']) as [$file, $call]) {
            $statement = $call->getAttribute('parent');
            $closure = $call->args[0]->value ?? null;
            $refusal = $call->args[1]->value ?? null;

            $isAssert = $refusal instanceof ClassConstFetch
                && $refusal->class instanceof Name
                && $refusal->class->getLast() === class_basename(ValidationException::class);

            if (! $isAssert || ! $statement instanceof Expression || ! $closure instanceof ArrowFunction) {
                continue;
            }

            $statements = $statement->getAttribute('parent')->stmts ?? [];
            $before = $statements[(int) array_search($statement, $statements, true) - 1] ?? null;
            $made = $before instanceof Expression && $before->expr instanceof Assign ? $before->expr : null;

            if ($made === null || ! self::makesCommandData($made->expr, $types)) {
                continue;
            }

            $isLocal = static fn (Node $node): bool => $node instanceof Variable
                && $made->var instanceof Variable
                && $node->name === $made->var->name;

            $reads = new NodeFinder()->find($closure, $isLocal);

            if (count($reads) === 1 && count(new NodeFinder()->find($statements, $isLocal)) === 2) {
                $file->replace($reads[0], $made->expr);

                $block = $statement->getAttribute('parent');

                $block->stmts = array_values(
                    array_filter($statements, static fn (Node $kept): bool => $kept !== $before),
                );

                $file->markChanged();
            }
        }
    }

    /**
     * Whether the expression makes a Data of a command, alone or inside the command it is for.
     */
    private static function makesCommandData(Expr $expression, TypeFamilyIndex $types): bool
    {
        $builds = new NodeFinder()->findInstanceOf([$expression], StaticCall::class);

        return array_any($builds, static fn (StaticCall $build): bool => $build->class instanceof Name
            && $types->isBelow(CodebaseTree::resolvedNameOf($build->class), CommandData::class));
    }

    /**
     * The method that makes the Data from a value of the type: its own factory method of that class, or the checked one for a
     * value of no class; none for any other class, such as a request.
     *
     * @param  ClassLike|null  $data
     * @param  string|null  $type
     * @param  TypeFamilyIndex  $types
     * @return Option<string>
     */
    private function factoryNameFor(ClassLike|null $data, string|null $type, TypeFamilyIndex $types): Option
    {
        if ($type === null || $type === 'array') {
            return new Some('validateAndCreate');
        }

        foreach ($data?->getMethods() ?? [] as $method) {
            $name = $method->name->toString();
            $isFactory = $method->isStatic() && str_starts_with($name, 'from') && $name !== 'fromTool';

            foreach ($isFactory && $method->params !== [] ? self::classNamesOf($method->params[0]) : [] as $taken) {
                $takenName = CodebaseTree::resolvedNameOf($taken);

                if ($takenName === $type || $types->isBelow($type, $takenName)) {
                    return new Some($name);
                }
            }
        }

        return new None();
    }

    /**
     * The value as the parameter takes it: an array given for a value of a Data class becomes that Data.
     */
    private static function typedValueOf(Expr $value, Param $parameter, TreeFile $file, TypeFamilyIndex $types): Expr
    {
        if (! $value instanceof Array_) {
            return $value;
        }

        foreach (self::classNamesOf($parameter) as $name) {
            $class = CodebaseTree::resolvedNameOf($name);

            if ($types->isBelow($class, JournalData::class)) {
                return new StaticCall(ClassNameWriter::nameFor($file, $class), 'from', [new Arg($value)]);
            }
        }

        return $value;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                        'a Data of a command made from an array is made with its own new(...)',
                        new CommandDataWriter(),
                        [
                            'tests/Fixtures/RefactorTools/CommandData/ParcelData.php',
                            'tests/Fixtures/RefactorTools/CommandData/Mailroom.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'the Data a command takes gets its own new(...), and a from() of one value becomes the method it stands for',
                        new CommandDataWriter(),
                        [
                            'tests/Fixtures/RefactorTools/CommandData/CreateShelfCommand.php',
                            'tests/Fixtures/RefactorTools/CommandData/CreateShelfData.php',
                            'tests/Fixtures/RefactorTools/CommandData/ShelfRoom.php',
                        ],
                    ),
                ];
            }
        };
    }
}
