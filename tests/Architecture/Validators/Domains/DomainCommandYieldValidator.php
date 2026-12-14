<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A domain's command handler that yields a command of its own domain, also in an atomic batch: a model does the whole change
 * itself, so the handler calls the model instead of splitting the change into small commands. Each fault is
 * "line<TAB>Handler yields Command".
 *
 * @extends CodeValidator<string>
 */
final readonly class DomainCommandYieldValidator extends CodeValidator
{
    /**
     * The domain a class belongs to, as its first group, also inside a fixture. The engine's own handlers may yield the
     * engine's commands that run after the commit, such as starting a process.
     */
    private const string MODULE = '/^(.*?Domain\\\\(?:Core\\\\)?\w+)\\\\/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'domain-command-yield:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $module = self::moduleOf($class->namespacedName?->toString() ?? '');

            if ($module === '' || ! HandlerAssertValidator::isHandler($class)) {
                continue;
            }

            foreach (NodeIndex::findInstanceOf($class, Yield_::class) as $yield) {
                $new = $yield->value;

                $command = $new instanceof New_ && $new->class instanceof Name ? DomainDependencyReader::fullNameOf(
                    $new->class,
                ) : '';

                if (str_ends_with($command, 'Command') && self::moduleOf($command) === $module) {
                    $faults[] = "{$yield->getStartLine()}\t{$class->name} yields ".class_basename($command);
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
        return 'A handler yields no command of its own module: let the model do the whole change, and remove a command '
            .'nothing else dispatches.';
    }

    /**
     * The module of a full class name, empty outside every domain and engine part.
     */
    private static function moduleOf(string $className): string
    {
        if (self::regexMatch(self::MODULE, $className, $matches) === 1) {
            return $matches[1];
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * A handler yielding its own module's command is found, and an event it yields is not.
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
                        'a handler yielding a command of its own module is found, and an event it yields is not',
                        [
                            'tests/Fixtures/OwnCommandYields',
                        ],
                        [
                            "15\tLaunchKiteHandler yields TieKiteCommand",
                        ],
                    ),
                ];
            }
        };
    }
}
