<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\ShellLines;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Contracts\ShellLineReader;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\ShellLines\FolderGuard;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FolderGuard::class)]
final class FolderGuardTest extends EngineTestCase
{
    use RecordsNativeChildren;

    /**
     * The copy of the project the child agent works in.
     */
    private const string FOLDER = '/Users/ada/.local/share/journal/worktrees/ada-builder/project';

    #[TestWith(['cat /Users/ada/notes.md'])]
    #[TestWith(['V=/Users/ada; cat $V/notes.md'])]
    #[TestWith(['for f in ~/notes.md; do cat $f; done'])]
    public function test_a_child_on_the_users_machine_stays_in_its_copy(string $command): void
    {
        [$child] = $this->childWithRun();

        $this->assertTrue($this->isRefused($child, $command));
        $this->assertFalse($this->isRefused($this->terminalAgent(), $command));
    }

    public function test_the_card_of_a_child_names_the_copy_it_stays_in(): void
    {
        [$child] = $this->childWithRun();

        $guard = $this->app->make(FolderGuard::class);

        $this->assertSame(self::FOLDER, $guard->folderOf($child->actorId())->get());
        $this->assertTrue($guard->folderOf($this->terminalAgent()->actorId())->isEmpty());
    }

    public function test_what_the_driver_of_an_agent_splits_off_stays_where_that_agent_has_to_stay(): void
    {
        [$child, $runId] = $this->childWithRun();
        $terminal = $this->terminalAgent();
        $freeRunId = $this->runOf($terminal->actorId, 'claude');

        $heldPart = $this->startedChildOf($child, $runId);
        $freePart = $this->startedChildOf($terminal, $freeRunId);

        $this->observedRunOf($heldPart, $runId);
        $this->observedRunOf($freePart, $freeRunId);

        $this->assertTrue($this->isRefused($heldPart, 'cat /Users/ada/notes.md'));
        $this->assertFalse($this->isRefused($freePart, 'cat /Users/ada/notes.md'));
    }

    #[TestWith(['cat %s'])]
    #[TestWith(['F=%s; head -3 $F > /tmp/found.txt'])]
    #[TestWith(['for f in %s; do cat $f; done'])]
    public function test_a_child_reads_what_its_own_run_saved_and_not_what_another_saved(string $command): void
    {
        [$child, $runId] = $this->childWithRun();

        $this->assertFalse($this->isRefused($child, sprintf($command, self::outputOf($runId))));
        $this->assertTrue($this->isRefused($child, sprintf($command, self::outputOf((string) Str::ulid()))));
    }

    public function test_a_loop_reads_what_the_brief_names(): void
    {
        [$child] = $this->childWithRun();

        $this->assertFalse($this->isRefused($child, 'for f in /Users/ada/plans/day.md; do cat $f; done'));
        $this->assertTrue($this->isRefused($child, 'cat /Users/ada/plans/day.md > /Users/ada/plans/copy.md'));
    }

    #[TestWith([ToolType::Read, '/Users/ada/notes.md'])]
    #[TestWith([ToolType::Read, '../../notes.md'])]
    #[TestWith([ToolType::Write, '/Users/ada/project/app/User.php'])]
    #[TestWith([ToolType::Write, '/Users/ada/plans/day.md'])]
    public function test_a_file_tool_of_a_child_stays_in_its_copy(ToolType $type, string $path): void
    {
        [$child] = $this->childWithRun();

        $this->assertTrue($this->isFileRefused($child, $type, $path));
        $this->assertFalse($this->isFileRefused($this->terminalAgent(), $type, $path));
    }

    #[TestWith([ToolType::Read, self::FOLDER.'/app/User.php'])]
    #[TestWith([ToolType::Read, 'app'])]
    #[TestWith([ToolType::Read, '/Users/ada/plans/day.md'])]
    #[TestWith([ToolType::Write, self::FOLDER.'/app/User.php'])]
    #[TestWith([ToolType::Write, '/tmp/found.txt'])]
    public function test_a_file_tool_opens_its_copy_and_reads_what_the_brief_names(ToolType $type, string $path): void
    {
        [$child] = $this->childWithRun();

        $this->assertFalse($this->isFileRefused($child, $type, $path));
    }

    public function test_a_child_works_in_its_own_copy_and_not_in_another_wherever_the_setting_puts_them(): void
    {
        config(['journal.copies_folder' => '.copies']);

        [$child] = $this->childWithRun();

        $folder = '/Users/ada/.copies/ada-builder/project';
        $isRefused = fn (string $path): bool => $this->isFileRefused(
            $child,
            ToolType::Write,
            $path,
            "{$folder}/domain",
        );

        $this->assertFalse($isRefused("{$folder}/app/User.php"));
        $this->assertTrue($isRefused('/Users/ada/.copies/bert-builder/project/app/User.php'));
    }

    public function test_a_file_tool_reads_a_skill_of_its_own_run_and_never_its_token(): void
    {
        [$child, $runId] = $this->childWithRun();

        $folder = '/Users/ada/project/.journal/localhost/chats/'.strtolower($runId);

        $this->assertFalse($this->isFileRefused($child, ToolType::Read, "{$folder}/skills/plans/SKILL.md"));
        $this->assertTrue($this->isFileRefused($child, ToolType::Read, "{$folder}/token"));
    }

    /**
     * A child agent on the user's machine whose brief names a folder, with the id of its run.
     *
     * @return array{AgentResource, string}
     */
    private function childWithRun(): array
    {
        $parent = $this->terminalAgent();
        $child = $this->terminalAgent();
        $inbox = $this->openInbox('Plans', [$parent, $child]);

        $digest = hash('sha256', $child->id);
        $data = AssignmentReceiptData::new(InboxSubject::of('7'), $digest, $digest);
        $work = 'Read /Users/ada/plans.';

        $this->asActor($parent, fn () => $this->dispatch(
            new AssignAgentCommand($parent->id, $child->id, $inbox->id, $work, $data),
        ));

        $this->dispatch(new CreateDriverRunCommand(
            $child->actorId(),
            $inbox->id,
            DriverRun::hashOf('token'),
            $child->driver,
            workingFolder: new Some(self::FOLDER),
        ));

        return [$child, DriverRun::query()->where('actor_id', $child->actorId())->sole()->id];
    }

    /**
     * Whether the guard refuses the command in the copy of the project.
     */
    private function isRefused(Actor $agent, string $command): bool
    {
        $call = new HookCall('PreToolUse', ['cwd' => self::FOLDER], ToolType::Shell);
        $line = $this->app->make(ShellLineReader::class)->read($command);

        return $this->app->make(FolderGuard::class)->refusalOf($agent->actorId(), $call, $line)->isDefined();
    }

    /**
     * Whether the guard refuses a file tool that is given the path, in the copy of the project unless its shell stands elsewhere.
     */
    private function isFileRefused(
        Actor $agent,
        ToolType $type,
        string $path,
        string $currentFolder = self::FOLDER,
    ): bool {
        $call = new HookCall('PreToolUse', ['cwd' => $currentFolder], $type, filePaths: [$path]);

        return $this->app->make(FolderGuard::class)->fileRefusalOf($agent->actorId(), $call)->isDefined();
    }

    /**
     * A file a run saved the output of a tool in.
     */
    private static function outputOf(string $runId): string
    {
        $run = strtolower($runId);

        return "/Users/ada/project/.journal/localhost/chats/{$run}/projects/project/tool-results/a.txt";
    }
}
