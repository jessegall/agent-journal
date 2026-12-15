<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every command has its handler beside it, <Verb><Model>Handler in the command's namespace, and every handler's
 * #[Handles] names that command, so the bus finds each handler from its command. Each fault is "Class<TAB>why".
 *
 * @phpstan-type Fact array{0: 'command'|'handler', 1: string, 2: string}
 *
 * @extends CodeValidator<Fact>
 */
final readonly class CommandHandlerPairValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'command-handler-pair:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';
            $parent = $class->extends?->getLast() ?? '';

            if (! $class->isAbstract() && str_ends_with($name, 'Command') && str_ends_with($parent, 'Command')) {
                $facts[] = [
                    'command',
                    $name,
                    '',
                ];
            }

            $handled = self::handledBy($class);

            if (! $class->isAbstract() && $handled !== '') {
                $facts[] = [
                    'handler',
                    $name,
                    $handled,
                ];
            }
        }

        return $facts;
    }

    /**
     * @param  array<string, list<Fact>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $handlers = [];
        $commands = [];

        foreach (array_merge([], ...array_values($facts)) as [$type, $class, $handled]) {
            if ($type === 'handler') {
                $handlers[$class] = $handled;
            } else {
                $commands[] = $class;
            }
        }

        $faults = [];

        foreach ($commands as $command) {
            $handler = substr($command, 0, -strlen('Command')).'Handler';

            if (! isset($handlers[$handler])) {
                $faults[] = self::shortNameOf($command)."\thas no handler beside it";
            }
        }

        foreach ($handlers as $handler => $handled) {
            $command = substr($handler, 0, -strlen('Handler')).'Command';

            if ($handled !== $command) {
                $faults[] = self::shortNameOf($handler)."\thandles another command than the one beside it";
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Put each command\'s handler beside it as <Verb><Model>Handler, handling that command.';
    }

    /**
     * The command the handler's #[Handles] names, empty when it has none.
     */
    private static function handledBy(Class_ $class): string
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $argument = $attribute->args[0]->value ?? null;
                $isHandles = $attribute->name->getLast() === 'Handles';

                if ($isHandles && $argument instanceof ClassConstFetch && $argument->class instanceof Name) {
                    $resolved = $argument->class->getAttribute('resolvedName', $argument->class);

                    if ($resolved instanceof Name) {
                        return $resolved->toString();
                    }

                    return '';
                }
            }
        }

        return '';
    }

    /**
     * The class's name without its namespace.
     */
    private static function shortNameOf(string $class): string
    {
        return basename(str_replace('\\', '/', $class));
    }

    // ----------[ Tests ]----------

    /**
     * A command without its handler and a handler of another command are found.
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
                        'a command without its handler and a handler handling another command are found',
                        [
                            'tests/Fixtures/CommandHandlerPairs',
                        ],
                        [
                            "LabelShelfHandler\thandles another command than the one beside it",
                            "StockShelfCommand\thas no handler beside it",
                        ],
                    ),
                ];
            }
        };
    }
}
