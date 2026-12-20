<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Domains\RootModel;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\HandledCommandReader;
use Tests\Architecture\Support\ProjectNameReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\HandlerChildBinder;

/**
 * A command handler is handed the child its command names by the bus, which finds and locks it, and never looks it up
 * under its root by the id of the command.
 *
 * @phpstan-type ChildRead array{call: MethodCall, root: string, method: string, property: string}
 *
 * @extends CodeValidator<string>
 */
final readonly class HandlerChildReadValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'handler-child-read:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = ProjectNameReader::projectPath($file->path, base_path());
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->extends?->getLast() === class_basename(RootModel::class)) {
                $facts[] = "root\t{$class->name}";
            }

            foreach (self::childReadsIn($class) as $read) {
                $line = $read['call']->getStartLine();

                $facts[] = "read\t{$path}:{$line}\t{$class->name}\t{$read['root']}\t{$read['method']}";
            }
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $roots = [];
        $findings = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            $fields = explode("\t", $fact);

            if ($fields[0] === 'root') {
                $roots[] = $fields[1];
            }
        }

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            $fields = explode("\t", $fact);
            $record = substr($fields[4] ?? '', 3);

            // A record with a life of its own is no child the bus finds under its root.
            $isRoot = array_any($roots, str_ends_with(?, $record));

            if ($fields[0] === 'read' && ! $isRoot) {
                $findings[] = "{$fields[1]}\t{$fields[2]} looks up the child of \${$fields[3]}";
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Mark the id in the command with #[Child(...)] and take the record in handle(): php tools/refactor '
            .'handler-children --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new HandlerChildBinder();
    }

    /**
     * Each call in handle() that gets a child of a bound record by an id of the command, such as
     * $project->getStorage($command->storageId), or hands that read on for an id that may be missing.
     *
     * @param  Class_  $class
     * @return list<ChildRead>
     */
    public static function childReadsIn(Class_ $class): array
    {
        $handle = $class->getMethod('handle');
        $command = HandledCommandReader::commandOf($class);

        if ($handle === null || $command === null) {
            return [];
        }

        $names = self::parameterNamesOf($handle, $command);
        $reads = [];

        foreach (NodeIndex::findInstanceOf($handle->stmts ?? [], MethodCall::class) as $call) {
            $root = $call->var instanceof Variable && is_string($call->var->name) ? $call->var->name : '';
            $method = $call->name instanceof Identifier ? $call->name->toString() : '';
            $property = self::idPropertyOf(self::idGivenTo($call), $names['command']);
            $isRead = in_array($root, $names['records'], true) && str_starts_with($method, 'get');

            if ($isRead && $property !== '') {
                $reads[] = [
                    'call' => $call,
                    'root' => $root,
                    'method' => $method,
                    'property' => $property,
                ];
            }
        }

        return $reads;
    }

    /**
     * The value the read takes its id from: its one argument, or what its map() is called on for an id that may be
     * missing; none for any other call.
     */
    private static function idGivenTo(MethodCall $call): Node|null
    {
        if (! $call->isFirstClassCallable()) {
            if (count($call->args) === 1) {
                return $call->getArgs()[0]->value;
            }

            return null;
        }

        $mapping = $call->getAttribute('parent')?->getAttribute('parent');

        if ($mapping instanceof MethodCall) {
            return $mapping->var;
        }

        return null;
    }

    /**
     * The property of the command the value is, when it holds an id; empty for any other value.
     */
    private static function idPropertyOf(Node|null $value, string $command): string
    {
        $isRead = $value instanceof PropertyFetch
            && $value->var instanceof Variable
            && $value->var->name === $command
            && $value->name instanceof Identifier;

        if ($isRead && str_ends_with($value->name->toString(), 'Id')) {
            return $value->name->toString();
        }

        return '';
    }

    /**
     * The name handle() reads its command by, and those of what else it is handed.
     *
     * @param  ClassMethod  $handle
     * @param  string  $command
     * @return array{command: string, records: list<string>}
     */
    private static function parameterNamesOf(ClassMethod $handle, string $command): array
    {
        $names = [
            'command' => '',
            'records' => [],
        ];

        foreach ($handle->params as $parameter) {
            $name = CommandIdReadValidator::nameOf($parameter);

            if ($parameter->type instanceof Name && $parameter->type->getLast() === $command) {
                $names['command'] = $name;
            } else {
                $names['records'][] = $name;
            }
        }

        return $names;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a child looked up by an id of the command is found, also one that may be missing; one the bus hands over is not',
                        ['tests/Fixtures/HandlerChildReads'],
                        [
                            "tests/Fixtures/HandlerChildReads/MoveBookHandler.php:21\tMoveBookHandler looks up the child of \$shelf",
                            "tests/Fixtures/HandlerChildReads/MoveBookHandler.php:22\tMoveBookHandler looks up the child of \$shelf",
                        ],
                    ),
                ];
            }
        };
    }
}
