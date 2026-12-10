<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Command;
use App\Projects\ProjectTarget;
use App\Support\CommandRegistry;
use App\Support\Reflection\Reflector;
use Illuminate\Container\Container;
use Illuminate\Support\Str;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Fixtures\CommandGroups\Notes\Commands\DropNote\DropNoteCommand;
use Tests\Fixtures\CommandGroups\Notes\Commands\MoveNote\MoveNoteCommand;
use Tests\Fixtures\CommandGroups\Notes\Commands\RenameNote\RenameNoteHandler;
use Tests\Fixtures\CommandGroups\Notes\Commands\Support\NoteCommandHandler;
use Tests\Fixtures\CommandGroups\Notes\NoteCommand;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The bus commands a file declares: each concrete class that extends Command or a base command, with whether it
 * carries a projectId.
 *
 * @extends ArchitectureValidator<array{class: string, hasProjectId: bool}>
 */
final readonly class CommandDeclarationScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'command-declaration-2';
    }

    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->namespacedName === null || ! self::isCommand($class)) {
                continue;
            }

            $found[] = ['class' => $class->namespacedName->toString(), 'hasProjectId' => self::carriesProjectId($class)];
        }

        return $found;
    }

    /**
     * A command a handler takes: a class that is not abstract and extends Command or a domain's base command, such as
     * ProjectCommand.
     */
    private static function isCommand(Class_ $class): bool
    {
        $parent = $class->extends?->toString() ?? '';
        $extendsCommand = $parent === Command::class || ParsedFile::extendsType($parent, Command::class);

        return ! $class->isAbstract() && $extendsCommand;
    }

    private static function carriesProjectId(Class_ $class): bool
    {
        $parameters = $class->getMethod('__construct')->params ?? [];
        $promoted = array_any($parameters, self::isPromotedProjectId(...));
        $declared = array_any($class->getProperties(), self::isProjectIdProperty(...));

        return $promoted || $declared;
    }

    private static function isPromotedProjectId(Param $parameter): bool
    {
        return $parameter->flags !== 0 && $parameter->var instanceof Variable
            && $parameter->var->name === 'projectId';
    }

    private static function isProjectIdProperty(Property $property): bool
    {
        return array_any($property->props, fn ($declared) => $declared->name->toString() === 'projectId');
    }

    // ----------[ Tests ]----------

    /**
     * Every command implements its domain's group; a
     * command that carries a projectId implements ProjectTarget, and its handler extends the domain's handler base when
     * the domain has one. It fails on every place it finds.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a command outside its group or project is found', ['tests/Fixtures/CommandGroups'], [['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\AddNote\AddNoteCommand', 'hasProjectId' => true], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\DropNote\DropNoteCommand', 'hasProjectId' => false], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\MoveNote\MoveNoteCommand', 'hasProjectId' => true], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\RenameNote\RenameNoteCommand', 'hasProjectId' => false], ['class' => 'Tests\Fixtures\CommandGroups\Pins\Commands\AddPin\AddPinCommand', 'hasProjectId' => false]]), new FixtureCase('every command belongs to its group', ['tests/Fixtures/CommandGroups'], [['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\AddNote\AddNoteCommand', 'hasProjectId' => true], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\DropNote\DropNoteCommand', 'hasProjectId' => false], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\MoveNote\MoveNoteCommand', 'hasProjectId' => true], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\RenameNote\RenameNoteCommand', 'hasProjectId' => false], ['class' => 'Tests\Fixtures\CommandGroups\Pins\Commands\AddPin\AddPinCommand', 'hasProjectId' => false]])];
            }

            private const string FIXTURES = 'tests/Fixtures/CommandGroups';

            public function test_a_command_outside_its_group_or_project_is_found(): void
            {
                $faults = self::faultsIn([base_path(self::FIXTURES)]);

                $this->assertSame([
                    self::groupFault(DropNoteCommand::class, NoteCommand::class),
                    self::projectFault(MoveNoteCommand::class),
                    self::handlerFault(RenameNoteHandler::class, NoteCommandHandler::class),
                ], $faults);
            }

            public function test_every_command_belongs_to_its_group(): void
            {
                $faults = self::faultsIn([app_path(), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($faults);
            }

            /**
             * Each command of the folders that implements no group of its subject, or carries a projectId without
             * ProjectTarget, in name order.
             *
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (ArchitectureTester::findingsInFolders(CommandDeclarationScan::class, $folders) as $commands) {
                    foreach ($commands as $command) {
                        array_push($faults, ...self::faultsOf($command['class'], $command['hasProjectId']));
                    }
                }

                $faults = array_values(array_unique($faults));
                sort($faults);

                return $faults;
            }

            /**
             * @return list<string>
             */
            private static function faultsOf(string $command, bool $hasProjectId): array
            {
                $faults = [];
                $group = self::groupOf($command);

                $subject = Str::before($command, '\\Commands\\');

                if (! self::implements($command, $group)) {
                    $faults[] = self::groupFault($command, $group);
                }

                if ($hasProjectId && ! self::implements($command, ProjectTarget::class)) {
                    $faults[] = self::projectFault($command);
                }

                $handlerBase = self::handlerBaseOf($subject);

                foreach (self::handlersOf($command) as $handler) {
                    if (Reflector::exists($handlerBase) && ! Reflector::extendsType($handler, $handlerBase)) {
                        $faults[] = self::handlerFault($handler, $handlerBase);
                    }
                }

                return $faults;
            }

            private static function handlerFault(string $handler, string $base): string
            {
                return "{$handler} extends no {$base}";
            }

            /**
             * The handler base of a subject, such as Domain\\Chat\\Commands\\Support\\ChatCommandHandler; not every subject has one.
             */
            private static function handlerBaseOf(string $subject): string
            {
                $singular = Str::singular(class_basename($subject));

                return "{$subject}\\Commands\\Support\\{$singular}CommandHandler";
            }

            /**
             * The handler the bus found for the command, when it found one.
             *
             * @return list<string>
             */
            private static function handlersOf(string $command): array
            {
                $handler = Container::getInstance()->make(CommandRegistry::class)->handlerMap()[$command] ?? null;

                return $handler === null ? [] : [$handler];
            }

            private static function groupFault(string $command, string $group): string
            {
                return "{$command} implements no {$group}";
            }

            private static function projectFault(string $command): string
            {
                return "{$command} carries a projectId and implements no ".ProjectTarget::class;
            }

            /**
             * The base command of the command's domain: the part of its name before \Commands\, then the domain's last word in
             * the singular, such as Domain\Tasks\TaskCommand.
             */
            private static function groupOf(string $command): string
            {
                $subject = Str::before($command, '\\Commands\\');
                $singular = Str::singular(class_basename($subject));

                return "{$subject}\\{$singular}Command";
            }

            private static function implements(string $command, string $interface): bool
            {
                return Reflector::exists($interface) && Reflector::extendsType($command, $interface);
            }
        };
    }
}
