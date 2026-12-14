<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A domain's API or a store of the engine that gives back a command, so its caller decides whether and when the owner's
 * work happens. Each fault is "line<TAB>Api::method".
 *
 * @extends CodeValidator<string>
 */
final readonly class ApiCommandValidator extends CodeValidator
{
    /**
     * A type that stands for work still to be sent: a command, any message of the bus, or a batch of commands.
     */
    private const string COMMAND_TYPE = '/(?:Command|BusMessage|CommandBatch)$/';

    /**
     * The same types in the return line of a doc comment, also inside a list, an Option or a generator.
     */
    private const string COMMAND_RETURN_TAG = '/@return\b[^\n]*(?:Command|BusMessage|CommandBatch)\b/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'api-command:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $className = $class->name?->toString() ?? '';

            if (self::regexMatch(StoreQueryValidator::STORE_CLASS, $className) !== 1) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                if ($method->isPublic() && self::returnsCommand($method)) {
                    $faults[] = "{$method->getStartLine()}\t{$className}::{$method->name->toString()}";
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'An API does the work of its domain itself: dispatch the command there and give back its result. A caller '
            .'that makes one thing of several records marks its own command #[Atomic] and calls the API in its handler.';
    }

    /**
     * Whether the method's return type or the return line of its doc comment names a command.
     */
    private static function returnsCommand(ClassMethod $method): bool
    {
        $comment = $method->getDocComment()?->getText() ?? '';

        if (self::regexMatch(self::COMMAND_RETURN_TAG, $comment) === 1) {
            return true;
        }

        $names = $method->returnType === null ? [] : NodeIndex::findInstanceOf([$method->returnType], Name::class);

        return array_any($names, static fn (Name $name): bool => self::regexMatch(self::COMMAND_TYPE, $name->getLast()) === 1);
    }

    // ----------[ Tests ]----------

    /**
     * A method that gives back a command, a list of them or a batch is found.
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
                        'a command, an optional one, a list and a batch are found; a write that gives its record and a private method are not',
                        [
                            'tests/Fixtures/ApiCommands',
                        ],
                        [
                            "17\tLampsApi::lightLampCommand",
                            "22\tLampsApi::dimLampCommand",
                            "30\tLampsApi::lampCommands",
                            "37\tLampsApi::lampBatch",
                        ],
                    ),
                ];
            }
        };
    }
}
