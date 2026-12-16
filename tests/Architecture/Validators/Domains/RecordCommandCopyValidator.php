<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Bus\Contracts\BusMessage;
use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A command for one kind of record beside the command of its module that does the same job for every record through an
 * interface, such as DockProcessCommand beside DockRecordCommand taking a Dockable. Each fault is
 * "path:line<TAB>Class repeats Generic".
 *
 * @phpstan-type Fact array{
 *     module: string,
 *     name: string,
 *     isGeneric: bool,
 *     location: string,
 * }
 *
 * @extends CodeValidator<Fact>
 */
final readonly class RecordCommandCopyValidator extends CodeValidator
{
    /**
     * The generic suffix.
     */
    private const string GENERIC_SUFFIX = 'RecordCommand';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'record-command-copies:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';
            $module = self::moduleOf($name);
            $shortName = $class->name?->toString() ?? '';
            $isCommand = $module !== '' && str_ends_with($shortName, 'Command') && ParsedFile::extendsType($name, BusMessage::class);

            if ($isCommand) {
                $isGeneric = str_ends_with($shortName, self::GENERIC_SUFFIX) && self::takesInterface($class);

                $facts[] = self::fact($module, $shortName, $isGeneric, "{$relative}:{$class->getStartLine()}");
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
        $commands = array_merge([], ...array_values($facts));
        $faults = [];

        foreach ($commands as $generic) {
            if (! $generic['isGeneric']) {
                continue;
            }

            $verb = substr($generic['name'], 0, -strlen(self::GENERIC_SUFFIX));

            foreach ($commands as $command) {
                if (self::repeats($command, $generic, $verb)) {
                    $faults[] = "{$command['location']}\t{$command['name']} repeats {$generic['name']}";
                }
            }
        }

        $unique = array_values(array_unique($faults));

        sort($unique);

        return $unique;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Give the record an implementation of the generic command\'s interface and dispatch that command; delete the copy.';
    }

    /**
     * Whether the command does the generic command's job for one kind of record: same module, same leading action word.
     *
     * @param  Fact  $command
     * @param  Fact  $generic
     * @param  string  $verb
     * @return bool
     */
    private static function repeats(array $command, array $generic, string $verb): bool
    {
        $rest = substr($command['name'], strlen($verb));
        $startsWithVerb = str_starts_with($command['name'], $verb) && $rest !== '' && ctype_upper($rest[0]);

        return $command['module'] === $generic['module'] && $command['name'] !== $generic['name'] && $startsWithVerb;
    }

    /**
     * The namespace above the class's Commands folder; empty for a class in none.
     */
    private static function moduleOf(string $class): string
    {
        $position = strpos($class, '\\Commands\\');

        if ($position === false) {
            return '';
        }

        return substr($class, 0, $position);
    }

    /**
     * Whether a constructor value of the command is typed by an interface.
     */
    private static function takesInterface(Class_ $class): bool
    {
        $constructor = $class->getMethod('__construct');

        foreach ($constructor === null ? [] : $constructor->params as $parameter) {
            $type = $parameter->type instanceof Name ? DomainDependencyReader::fullNameOf($parameter->type) : '';

            if ($type !== '' && ParsedFile::isLoadable($type) && ParsedFile::reflectionOf($type)->isInterface()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  string  $module
     * @param  string  $name
     * @param  bool  $isGeneric
     * @param  string  $location
     * @return Fact
     */
    private static function fact(string $module, string $name, bool $isGeneric, string $location): array
    {
        return [
            'module' => $module,
            'name' => $name,
            'isGeneric' => $isGeneric,
            'location' => $location,
        ];
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                        'a command for one kind of record beside the generic one is found; a command of another verb is kept',
                        [
                            'tests/Fixtures/RecordCommandCopyValidator',
                        ],
                        [
                            "tests/Fixtures/RecordCommandCopyValidator/Commands/ShelveBook/ShelveBookCommand.php:9\tShelveBookCommand repeats ShelveRecordCommand",
                        ],
                    ),
                ];
            }
        };
    }
}
