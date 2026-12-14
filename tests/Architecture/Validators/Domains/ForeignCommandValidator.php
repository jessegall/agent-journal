<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A command handler that writes another domain's records as a consequence of its own work. It may pass its request on as
 * one command of another domain and run nothing beside it, or create or start something made of several new records,
 * where each command of another domain creates or adds. Each fault is "Handler<TAB>the other domains' commands".
 *
 * @extends CodeValidator<string>
 */
final readonly class ForeignCommandValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    private const string DOMAIN = '/^(Domain\\\\(?:Core\\\\)?\w+|Tests\\\\Fixtures\\\\\w+\\\\\w+)\\\\/';

    /**
     * A handler of something new that other domains' records are part of.
     */
    private const string CREATING_HANDLER = '/^(Create|Start)/';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'foreign-command:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $parent = $class->extends?->getLast() ?? '';

            if ($parent !== 'CommandHandler') {
                continue;
            }

            $domain = self::domainOf($class->namespacedName?->toString() ?? '');
            $commands = self::commandsOf($class);

            $foreign = array_filter($commands, static fn (string $command): bool => ! in_array(self::domainOf($command), [
                '',
                $domain,
            ], true));

            $label = $class->name?->toString() ?? '';

            if ($domain === '' || $foreign === [] || self::isAllowed($label, $commands, $foreign)) {
                continue;
            }

            $names = array_map(self::shortNameOf(...), $foreign);

            $faults[] = "{$label}\t".implode(', ', $names);
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Pass the request on as one command of the domain that owns it, and let what follows from it be a listener '
            .'on that domain\'s event.';
    }

    /**
     * Whether the handler only passes its request on, or makes its record out of new records alone.
     *
     * @param  string  $handler
     * @param  list<string>  $commands
     * @param  array<int, string>  $foreign
     * @return bool
     */
    private static function isAllowed(string $handler, array $commands, array $foreign): bool
    {
        $isPassedOn = count($commands) === 1;
        $isCreation = self::regexMatch(self::CREATING_HANDLER, $handler) === 1 && array_all($foreign, self::isCreation(...));

        return $isPassedOn || $isCreation;
    }

    /**
     * Whether the command creates a record or adds one to another.
     */
    private static function isCreation(string $command): bool
    {
        $name = self::shortNameOf($command);

        return str_starts_with($name, 'Create') || str_starts_with($name, 'Add');
    }

    /**
     * The commands the class makes, by their full names.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function commandsOf(Class_ $class): array
    {
        $commands = [];

        foreach (NodeIndex::findInstanceOf([$class], New_::class) as $creation) {
            $name = $creation->class instanceof Name ? $creation->class->toString() : '';

            if (str_ends_with($name, 'Command')) {
                $commands[] = $name;
            }
        }

        return $commands;
    }

    /**
     * The namespace of the domain a class is in; empty for a class of the engine, which every domain may use.
     */
    private static function domainOf(string $class): string
    {
        return self::regexMatch(self::DOMAIN, $class, $found) === 1 ? $found[1] : '';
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
     * A handler that writes in another domain beside its own work is found.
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
                        'a change that also writes elsewhere is found; passing on and creating a library are not',
                        [
                            'tests/Fixtures/ForeignCommands',
                        ],
                        [
                            "UpdateShelfHandler\tUpdateReaderCommand, CreateLetterCommand",
                        ],
                    ),
                ];
            }
        };
    }
}
