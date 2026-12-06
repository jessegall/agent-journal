<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Projects\Contracts\ProjectCommand;
use App\Support\Reflection\Reflector;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\Architecture\Support\CommandDeclarationScan;
use Tests\Architecture\Support\CommandGroupBaseline;
use Tests\Fixtures\CommandGroups\Notes\Commands\DropNote\DropNoteCommand;
use Tests\Fixtures\CommandGroups\Notes\Commands\MoveNote\MoveNoteCommand;
use Tests\Fixtures\CommandGroups\Notes\Contracts\NoteCommand;
use Tests\Support\ScanCache\DomainFiles;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every command implements its subject's command group, <Subject>\Contracts\<Singular subject>Command, as events
 * implement their subject's base event; and every command that carries a projectId implements ProjectCommand. The
 * commands not yet there are listed in a baseline that only shrinks.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of the app and the domains.')]
final class CommandGroupTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/CommandGroups';

    public function test_a_command_outside_its_group_or_its_project_is_found(): void
    {
        $faults = self::faultsIn([base_path(self::FIXTURES)]);

        $this->assertSame([
            self::groupFault(DropNoteCommand::class, NoteCommand::class),
            self::projectFault(MoveNoteCommand::class),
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
     * Each command of the folders that implements no group of its subject, or carries a projectId without
     * ProjectCommand, in name order.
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

        if (! self::implements($command, $group)) {
            $faults[] = self::groupFault($command, $group);
        }

        if ($hasProjectId && ! self::implements($command, ProjectCommand::class)) {
            $faults[] = self::projectFault($command);
        }

        return $faults;
    }

    private static function groupFault(string $command, string $group): string
    {
        return "{$command} implements no {$group}";
    }

    private static function projectFault(string $command): string
    {
        return "{$command} carries a projectId and implements no ".ProjectCommand::class;
    }

    /**
     * The command group of the command's subject: the part of its name before \Commands\, then Contracts and the
     * subject's last word in the singular, such as Domain\Tasks\Contracts\TaskCommand. The Projects subject's group is
     * ProjectsCommand, as ProjectCommand means a command inside one project.
     */
    private static function groupOf(string $command): string
    {
        $subject = Str::before($command, '\\Commands\\');
        $singular = Str::singular(class_basename($subject));
        $group = "{$subject}\\Contracts\\{$singular}Command";

        if ($group === ProjectCommand::class) {
            return "{$subject}\\Contracts\\ProjectsCommand";
        }

        return $group;
    }

    private static function implements(string $command, string $interface): bool
    {
        return interface_exists($interface) && Reflector::extendsType($command, $interface);
    }
}
