<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Bus\CommandTarget;
use App\Projects\ProjectTarget;
use App\Support\Reflection\Reflector;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\Architecture\Support\CommandDeclarationScan;
use Tests\Architecture\Support\CommandGroupBaseline;
use Tests\Fixtures\CommandGroups\Notes\Commands\DropNote\DropNoteCommand;
use Tests\Fixtures\CommandGroups\Notes\Commands\MoveNote\MoveNoteCommand;
use Tests\Fixtures\CommandGroups\Notes\Commands\TagNote\TagNoteCommand;
use Tests\Fixtures\CommandGroups\Notes\Contracts\NoteCommand;
use Tests\Fixtures\CommandGroups\Pins\Contracts\PinCommand;
use Tests\Fixtures\CommandGroups\Tags\TagEntity;
use Tests\Support\ScanCache\DomainFiles;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every command implements its domain's group, which extends the domain's entity, and no other domain's entity; a
 * command that carries a projectId implements ProjectTarget. Commands not yet there sit in a baseline that only shrinks.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of the app and the domains.')]
final class CommandGroupTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/CommandGroups';

    public function test_a_command_outside_its_group_entity_or_project_and_a_group_outside_its_entity_are_found(): void
    {
        $faults = self::faultsIn([base_path(self::FIXTURES)]);

        $this->assertSame([
            self::groupFault(DropNoteCommand::class, NoteCommand::class),
            self::projectFault(MoveNoteCommand::class),
            self::foreignEntityFault(TagNoteCommand::class, TagEntity::class),
            self::entityFault(PinCommand::class, 'Tests\\Fixtures\\CommandGroups\\Pins\\PinEntity'),
        ], $faults);
    }

    public function test_only_the_commands_in_the_baseline_are_outside_their_group(): void
    {
        $faults = self::faultsIn([app_path(), ...DomainFiles::domainCode()]);

        $this->assertSame(CommandGroupBaseline::remaining(), $faults);
    }

    public function test_the_baseline_only_shrinks(): void
    {
        $committed = new Process(['git', 'show', 'HEAD:tests/Architecture/Support/command-group-baseline.json'], base_path());
        $committed->run();

        if (! $committed->isSuccessful()) {
            $this->markTestSkipped('The baseline has no committed version yet.');
        }

        $before = CommandGroupBaseline::decoded($committed->getOutput());
        $added = array_values(array_diff(CommandGroupBaseline::remaining(), $before));

        $this->assertNoResults($added, 'A command was added outside its group: give it its interface instead.');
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

        foreach (ScanCache::findingsInFolders(new CommandDeclarationScan(), $folders) as $commands) {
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

        return $faults;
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

        foreach (array_diff($names, $throughTargets) as $name) {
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
     * A target interface and every interface it extends; nothing for any other interface.
     *
     * @param  Reflector<object>  $interface
     * @return list<string>
     */
    private static function targetInterfacesOf(Reflector $interface): array
    {
        if (! Reflector::extendsType($interface->name(), CommandTarget::class)) {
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
     * The command group of the command's subject: the part of its name before \Commands\, then Contracts and the
     * subject's last word in the singular, such as Domain\Tasks\Contracts\TaskCommand.
     */
    private static function groupOf(string $command): string
    {
        $subject = Str::before($command, '\\Commands\\');
        $singular = Str::singular(class_basename($subject));

        return "{$subject}\\Contracts\\{$singular}Command";
    }

    private static function implements(string $command, string $interface): bool
    {
        $isInterface = Reflector::exists($interface) && Reflector::of($interface)->isInterface();

        return $isInterface && Reflector::extendsType($command, $interface);
    }
}
