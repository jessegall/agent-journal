<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\Some;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\HandledCommandReader;
use Tests\Architecture\Validators\Domains\CommandIdReadValidator;
use Tests\Architecture\Validators\Domains\HandlerChildReadValidator;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ClassNameWriter;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Fixes what HandlerChildReadValidator finds: the id in the command is marked #[Child(...)], and handle() takes the
 * record in place of looking it up. An id that may be missing is left for a user.
 *
 * @phpstan-import-type ChildRead from HandlerChildReadValidator
 */
final class HandlerChildBinder extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->bindChildren(...), UnusedImportDropper::class];
    }

    /**
     * Has the bus hand each handler the child it looks up.
     */
    private function bindChildren(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);

        foreach ($tree->nodesOf(Class_::class, ['Handles']) as [$file, $class]) {
            $handle = $class->getMethod('handle');
            $commandName = HandledCommandReader::commandNameOf($class);

            if ($handle === null || $commandName === null) {
                continue;
            }

            $command = CodebaseTree::resolvedNameOf($commandName);
            $commandFile = $tree->declaringFileOf($command);

            foreach (HandlerChildReadValidator::childReadsIn($class) as $read) {
                $child = self::childOf($read, $handle, $tree);
                $parameter = self::constructorParameterOf($command, $read['property'], $tree);
                $isChild = $child !== null && $types->isBelow($child, ChildModel::class);

                if (! $isChild || $commandFile === null || $parameter === null || $read['call']->isFirstClassCallable()) {
                    $line = $read['call']->getStartLine();

                    fwrite(STDERR, "{$file->path}:{$line}: mark the child in the command by hand\n");

                    continue;
                }

                self::markChild($commandFile, $parameter, $child, $read['root']);

                self::setChildParameter($file, $handle, $read, $child);
            }
        }
    }

    /**
     * The class the read gives back; none when the tree does not say it.
     *
     * @param  ChildRead  $read
     * @param  ClassMethod  $handle
     * @param  CodebaseTree  $tree
     * @return string|null
     */
    private static function childOf(array $read, ClassMethod $handle, CodebaseTree $tree): string|null
    {
        foreach ($handle->params as $parameter) {
            if (CommandIdReadValidator::nameOf($parameter) === $read['root'] && $parameter->type instanceof Name) {
                $record = CodebaseTree::resolvedNameOf($parameter->type);
                $type = $tree->methodOf($record, $read['method'])?->returnType;

                if ($type instanceof Name) {
                    return CodebaseTree::resolvedNameOf($type);
                }

                return null;
            }
        }

        return null;
    }

    /**
     * The parameter of the command's constructor with the name; none when it has none.
     */
    private static function constructorParameterOf(string $command, string $name, CodebaseTree $tree): Param|null
    {
        foreach ($tree->classDeclaration($command)?->getMethod('__construct')->params ?? [] as $parameter) {
            if (CommandIdReadValidator::nameOf($parameter) === $name) {
                return $parameter;
            }
        }

        return null;
    }

    /**
     * Marks the id as that of a child, under the property of its root when the command names more records.
     */
    private static function markChild(TreeFile $file, Param $parameter, string $child, string $root): void
    {
        $arguments = [new Arg(new ClassConstFetch(ClassNameWriter::nameFor($file, $child), 'class'))];

        if (count($file->findInstances(Attribute::class, self::isTarget(...))) > 1) {
            $under = new New_(ClassNameWriter::nameFor($file, Some::class), [new Arg(new String_("{$root}Id"))]);

            $arguments[] = new Arg($under, name: new Identifier('under'));
        }

        $mark = new Attribute(ClassNameWriter::nameFor($file, Child::class), $arguments);

        $parameter->attrGroups[] = new AttributeGroup([$mark]);

        $file->markChanged();
    }

    /**
     * Whether the attribute marks an id as that of a record the bus loads.
     */
    private static function isTarget(Attribute $attribute): bool
    {
        return $attribute->name->getLast() === 'Target';
    }

    /**
     * Gives handle() the child after its root, in place of the read and of the local it was kept in.
     *
     * @param  TreeFile  $file
     * @param  ClassMethod  $handle
     * @param  ChildRead  $read
     * @param  string  $child
     */
    private static function setChildParameter(TreeFile $file, ClassMethod $handle, array $read, string $child): void
    {
        $name = substr($read['property'], 0, -2);
        $taken = new Param(new Variable($name), type: ClassNameWriter::nameFor($file, $child));
        $names = array_map(CommandIdReadValidator::nameOf(...), $handle->params);
        $rootAt = (int) array_search($read['root'], $names, true);
        $assignment = $read['call']->getAttribute('parent');

        array_splice($handle->params, $rootAt + 1, 0, [$taken]);

        $local = $assignment instanceof Assign && $assignment->var instanceof Variable ? $assignment->var->name : null;

        if ($assignment instanceof Assign && is_string($local)) {
            self::dropLocal($handle, $assignment, $local, $name);
        } else {
            $file->replace($read['call'], new Variable($name));
        }

        self::dropUnreadCommand($handle);

        $file->markChanged();
    }

    /**
     * Drops the statement that kept the record in a local, whose reads then read the parameter.
     */
    private static function dropLocal(ClassMethod $handle, Assign $assignment, string $local, string $name): void
    {
        $statement = $assignment->getAttribute('parent');

        $handle->stmts = array_values(
            array_filter($handle->stmts ?? [], static fn (Node $kept): bool => $kept !== $statement),
        );

        $isLocal = static fn (Node $node): bool => $node instanceof Variable && $node->name === $local;

        foreach (TreeFile::findInstancesIn($handle->stmts, Variable::class, $isLocal) as $read) {
            $read->name = $name;
        }
    }

    /**
     * Drops the command from handle() when nothing in it reads the command any more.
     */
    private static function dropUnreadCommand(ClassMethod $handle): void
    {
        $parameters = array_filter($handle->params, static function (Param $parameter) use ($handle): bool {
            $name = CommandIdReadValidator::nameOf($parameter);
            $isCommand = $parameter->type instanceof Name && str_ends_with($parameter->type->getLast(), 'Command');
            $reads = TreeFile::findIn($handle->stmts ?? [], static fn (Node $node): bool => $node instanceof Variable && $node->name === $name);

            return ! $isCommand || $reads !== [];
        });

        $handle->params = array_values($parameters);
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
                $folder = 'tests/Fixtures/RefactorTools/HandlerChildren';

                return [
                    new ToolFixtureCase(
                        'the bus hands over the child a handler looked up, under its root when the command names more records',
                        new HandlerChildBinder(),
                        [
                            "{$folder}/Shelf.php",
                            "{$folder}/Book.php",
                            "{$folder}/MoveBookCommand.php",
                            "{$folder}/MoveBookHandler.php",
                            "{$folder}/LendBookCommand.php",
                            "{$folder}/LendBookHandler.php",
                        ],
                    ),
                ];
            }
        };
    }
}
