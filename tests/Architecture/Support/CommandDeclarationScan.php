<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Bus\Attributes\HandledBy;
use App\Bus\Command;
use App\Bus\CommandEntity;
use App\Entity;
use App\Projects\ProjectTarget;
use App\Support\Reflection\Reflector;
use Illuminate\Support\Str;
use PhpOption\Option;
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
use Tests\Fixtures\CommandGroups\Notes\Commands\TagNote\TagNoteCommand;
use Tests\Fixtures\CommandGroups\Notes\NoteCommand;
use Tests\Fixtures\CommandGroups\Pins\PinCommand;
use Tests\Fixtures\CommandGroups\Tags\TagEntity;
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
     * Every command implements its domain's group, which extends the domain's entity, and no other domain's entity; a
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
                return [new FixtureCase('a command outside its group entity or project and a group outside its entity are found', ['tests/Fixtures/CommandGroups'], [['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\AddNote\AddNoteCommand', 'hasProjectId' => true], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\DropNote\DropNoteCommand', 'hasProjectId' => false], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\MoveNote\MoveNoteCommand', 'hasProjectId' => true], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\RenameNote\RenameNoteCommand', 'hasProjectId' => false], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\TagNote\TagNoteCommand', 'hasProjectId' => false], ['class' => 'Tests\Fixtures\CommandGroups\Pins\Commands\AddPin\AddPinCommand', 'hasProjectId' => false]]), new FixtureCase('every command belongs to its group', ['tests/Fixtures/CommandGroups'], [['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\AddNote\AddNoteCommand', 'hasProjectId' => true], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\DropNote\DropNoteCommand', 'hasProjectId' => false], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\MoveNote\MoveNoteCommand', 'hasProjectId' => true], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\RenameNote\RenameNoteCommand', 'hasProjectId' => false], ['class' => 'Tests\Fixtures\CommandGroups\Notes\Commands\TagNote\TagNoteCommand', 'hasProjectId' => false], ['class' => 'Tests\Fixtures\CommandGroups\Pins\Commands\AddPin\AddPinCommand', 'hasProjectId' => false]])];
            }

            private const string FIXTURES = 'tests/Fixtures/CommandGroups';

            public function test_a_command_outside_its_group_entity_or_project_and_a_group_outside_its_entity_are_found(): void
            {
                $faults = self::faultsIn([base_path(self::FIXTURES)]);

                $this->assertSame([
                    self::groupFault(DropNoteCommand::class, NoteCommand::class),
                    self::projectFault(MoveNoteCommand::class),
                    self::handlerFault(RenameNoteHandler::class, NoteCommandHandler::class),
                    self::foreignEntityFault(TagNoteCommand::class, TagEntity::class),
                    self::entityFault(PinCommand::class, 'Tests\\Fixtures\\CommandGroups\\Pins\\PinEntity'),
                ], $faults);
            }

            public function test_every_command_belongs_to_its_group(): void
            {
                $faults = self::faultsIn([app_path(), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($faults);
            }

            /**
             * Each command of the folders that implements no group of its subject, implements another subject's entity, or
             * carries a projectId without ProjectTarget, and each group that extends no entity of its subject, in name order.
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
                $entity = self::entityOf($subject);

                if (! self::implements($command, $group)) {
                    $faults[] = self::groupFault($command, $group);
                }

                if (self::implements($command, $group) && ! self::implements($group, $entity)) {
                    $faults[] = self::entityFault($group, $entity);
                }

                foreach (self::foreignEntitiesOf($command, $subject) as $foreign) {
                    $faults[] = self::foreignEntityFault($command, $foreign);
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
             * The handler the command names in HandledBy, when it names one.
             *
             * @return list<string>
             */
            private static function handlersOf(string $command): array
            {
                return Reflector::find($command)
                    ->flatMap(self::handledByOf(...))
                    ->map(self::handlerNameOf(...))
                    ->map(self::listOf(...))
                    ->getOrElse([]);
            }

            /**
             * @param  Reflector<object>  $command
             * @return Option<HandledBy>
             */
            private static function handledByOf(Reflector $command): Option
            {
                return $command->attributes(HandledBy::class)->first();
            }

            private static function handlerNameOf(HandledBy $attribute): string
            {
                return $attribute->handler;
            }

            /**
             * @return list<string>
             */
            private static function listOf(string $handler): array
            {
                return [$handler];
            }

            private static function groupFault(string $command, string $group): string
            {
                return "{$command} implements no {$group}";
            }

            private static function entityFault(string $group, string $entity): string
            {
                return "{$group} extends no {$entity}";
            }

            private static function foreignEntityFault(string $command, string $entity): string
            {
                return "{$command} implements {$entity} of another subject";
            }

            /**
             * The entity interface of a subject: its root, then the subject's last word in the singular and Entity, such as
             * App\\Projects\\ProjectEntity.
             */
            private static function entityOf(string $subject): string
            {
                $singular = Str::singular(class_basename($subject));

                return "{$subject}\\{$singular}Entity";
            }

            /**
             * The entity interfaces of another subject the command implements other than through a target, which any subject
             * may implement.
             *
             * @return list<string>
             */
            private static function foreignEntitiesOf(string $command, string $subject): array
            {
                $interfaces = Reflector::find($command)->map(self::interfacesOf(...))->getOrElse([]);
                $names = array_map(self::nameOf(...), $interfaces);
                $throughTargets = array_merge([], ...array_map(self::targetInterfacesOf(...), $interfaces));
                $foreign = [];

                $bases = [Entity::class, CommandEntity::class];

                foreach (array_diff($names, $throughTargets, $bases) as $name) {
                    $isEntity = str_ends_with($name, 'Entity') && ! str_starts_with($name, $subject.'\\');

                    if ($isEntity) {
                        $foreign[] = $name;
                    }
                }

                return $foreign;
            }

            /**
             * @param  Reflector<object>  $interface
             */
            private static function nameOf(Reflector $interface): string
            {
                return $interface->name();
            }

            /**
             * The project target and every interface it extends; nothing for any other interface.
             *
             * @param  Reflector<object>  $interface
             * @return list<string>
             */
            private static function targetInterfacesOf(Reflector $interface): array
            {
                if (! Reflector::matchesType($interface->name(), ProjectTarget::class)) {
                    return [];
                }

                return [$interface->name(), ...array_map(self::nameOf(...), $interface->interfaces())];
            }

            /**
             * @param  Reflector<object>  $declaration
             * @return list<Reflector<object>>
             */
            private static function interfacesOf(Reflector $declaration): array
            {
                return $declaration->interfaces();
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
