<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\HandledCommandReader;
use Tests\Architecture\Support\IdParameterReader;
use Tests\Architecture\Validators\Domains\CommandIdReadValidator;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\NodeReplacer;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what CommandIdReadValidator finds: an id read on a bound record in handle() reads the command's property, the
 * command joining handle()'s parameters when it is missing; a private method handed the record only for its id takes
 * the id instead; and a handle() parameter left unused is dropped.
 */
final class CommandIdReadWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->readIdsFromCommands(...), UnusedImportDropper::class];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function readIdsFromCommands(CodebaseTree $tree): void
    {
        $bound = [];

        foreach ($tree->files('Command') as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $bound[(string) $class->name] = CommandIdReadValidator::boundPropertiesOf($class);
            }
        }

        foreach ($tree->files('Handles') as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $command = HandledCommandReader::commandOf($class);

                if ($command === null) {
                    continue;
                }

                $properties = array_flip($bound[$command] ?? []);

                if ($properties !== [] && self::rewriteHandler($class, $command, $properties)) {
                    $file->markChanged();
                }
            }
        }
    }

    /**
     * Rewrites one handler's id reads, by the property each handle() parameter is bound from.
     *
     * @param  Class_  $class
     * @param  string  $command
     * @param  array<string, string>  $properties  the command property, by the handle() parameter it binds
     * @return bool
     */
    private static function rewriteHandler(Class_ $class, string $command, array $properties): bool
    {
        $handle = $class->getMethod('handle');
        $reads = array_filter(CommandIdReadValidator::idReadsIn($class), static fn (array $read): bool => isset($properties[$read['parameter']]));

        if ($handle === null || $reads === []) {
            return false;
        }

        $commandVariable = self::commandVariableOf($handle, $command);

        foreach ($reads as $read) {
            $property = $properties[$read['parameter']];

            if ($read['method'] === $handle) {
                self::replace($read['node'], new PropertyFetch(new Variable($commandVariable), $property));
            }
        }

        foreach ($properties as $parameter => $property) {
            self::handIdsTo($class, $handle, $parameter, $commandVariable, $property);
        }

        self::dropUnusedParameters($handle);

        return true;
    }

    /**
     * The name handle() reads its command by, adding the command as its first parameter when it takes none.
     */
    private static function commandVariableOf(ClassMethod $handle, string $command): string
    {
        foreach ($handle->params as $parameter) {
            if ($parameter->type instanceof Name && $parameter->type->getLast() === $command) {
                return CommandIdReadValidator::nameOf($parameter);
            }
        }

        array_unshift($handle->params, new Param(new Variable('command'), null, new Name($command)));

        return 'command';
    }

    /**
     * Has each private method handed the record only for its id take the id: its parameter becomes the property's
     * string, its reads the parameter, and handle() passes the command's property.
     */
    private static function handIdsTo(Class_ $class, ClassMethod $handle, string $parameter, string $commandVariable, string $property): void
    {
        foreach (CommandIdReadValidator::handedTo($class, $handle, $parameter) as [$method, $position]) {
            $inner = $method->params[$position];
            $innerName = CommandIdReadValidator::nameOf($inner);
            $uses = self::usesOf($method, $innerName);
            $idReads = array_filter($uses, self::isIdReadOf(...));

            if ($uses === [] || count($idReads) !== count($uses)) {
                continue;
            }

            foreach ($idReads as $use) {
                self::replace($use->getAttribute('parent'), new Variable($property));
            }

            $inner->var = new Variable($property);
            $inner->type = new Identifier('string');

            self::passPropertyIn($handle, $method, $position, $parameter, $commandVariable, $property);
        }
    }

    /**
     * Has handle() pass the command's property where it passed the record to the method.
     */
    private static function passPropertyIn(ClassMethod $handle, ClassMethod $method, int $position, string $parameter, string $commandVariable, string $property): void
    {
        $finder = new NodeFinder();

        $calls = $finder->findInstanceOf($handle->stmts ?? [], CallLike::class);

        foreach ($calls as $call) {
            if (! self::isCallOf($call, $method)) {
                continue;
            }

            $argument = $call->getArgs()[$position] ?? null;

            if ($argument instanceof Arg && $argument->value instanceof Variable && $argument->value->name === $parameter) {
                $argument->value = new PropertyFetch(new Variable($commandVariable), $property);
            }
        }
    }

    /**
     * Whether the call is a method or static call of the method, by its name.
     */
    private static function isCallOf(CallLike $call, ClassMethod $method): bool
    {
        return ($call instanceof MethodCall || $call instanceof StaticCall)
            && $call->name instanceof Identifier && $call->name->toString() === $method->name->toString();
    }

    /**
     * Every read of the variable in the method.
     *
     * @param  ClassMethod  $method
     * @param  string  $name
     * @return list<Variable>
     */
    private static function usesOf(ClassMethod $method, string $name): array
    {
        $finder = new NodeFinder();

        /**
         * @var list<Variable> $uses
         */
        $uses = $finder->find($method->stmts ?? [], static fn (Node $node): bool => $node instanceof Variable && $node->name === $name);

        return $uses;
    }

    /**
     * Whether the variable is read only for its id: getKey() or ->id on it.
     */
    private static function isIdReadOf(Variable $variable): bool
    {
        $parent = $variable->getAttribute('parent');

        $isGetKey = $parent instanceof MethodCall && $parent->var === $variable && $parent->name instanceof Identifier
            && in_array($parent->name->toString(), IdParameterReader::ID_METHODS, true);

        $isId = $parent instanceof PropertyFetch && $parent->var === $variable && $parent->name instanceof Identifier
            && $parent->name->toString() === 'id';

        return $isGetKey || $isId;
    }

    /**
     * Drops each handle() parameter its body no longer reads.
     */
    private static function dropUnusedParameters(ClassMethod $handle): void
    {
        $kept = [];

        foreach ($handle->params as $parameter) {
            $name = CommandIdReadValidator::nameOf($parameter);

            if (self::usesOf($handle, $name) !== []) {
                $kept[] = $parameter;
            }
        }

        $handle->params = $kept;
    }

    /**
     * Puts the new node where the old one stood in its parent, and has the parent printed afresh.
     */
    private static function replace(Node $old, Node $new): void
    {
        NodeReplacer::replace($old, $new)->setAttribute('origNode', null);
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: ids read from bound records are read from the command.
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
                        'an id read from a bound record reads the command, and the record parameter goes',
                        new CommandIdReadWriter(),
                        [
                            'tests/Fixtures/RefactorTools/CommandIdReads/SendNoteCommand.php',
                            'tests/Fixtures/RefactorTools/CommandIdReads/SendNoteHandler.php',
                        ],
                    ),
                ];
            }
        };
    }
}
