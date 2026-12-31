<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\ShellLines;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ShellLineReader;
use Domain\Core\Agents\ShellLines\FolderGuard;
use Domain\Core\Agents\Support\FolderReach;
use Domain\Core\Agents\Tests\Support\StartsFolderChildren;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FolderGuard::class)]
final class FolderGuardTest extends EngineTestCase
{
    use StartsFolderChildren;

    #[TestWith(['cat /Users/ada/notes.md'])]
    #[TestWith(['V=/Users/ada; cat $V/notes.md'])]
    #[TestWith(['for f in ~/notes.md; do cat $f; done'])]
    public function test_a_child_on_the_users_machine_reads_outside_its_copy(string $command): void
    {
        [$child] = $this->childWithRun();

        $this->assertFalse($this->isRefused($child, $command));
    }

    #[TestWith(['touch /Users/ada/notes.md'])]
    #[TestWith(['V=/Users/ada; rm $V/notes.md'])]
    #[TestWith(['for f in ~/notes.md; do rm $f; done'])]
    #[TestWith(['cat /Users/ada/notes.md > /Users/ada/copy.md'])]
    public function test_a_child_on_the_users_machine_writes_only_in_its_copy(string $command): void
    {
        [$child] = $this->childWithRun();
        $deep = str_repeat('( ', 33).'ls'.str_repeat(' )', 33);

        $this->assertTrue($this->isRefused($child, $command));
        $this->assertTrue($this->isRefused($child, $deep));
        $this->assertFalse($this->isRefused($this->terminalAgent(), $command));
    }

    public function test_the_card_of_a_child_says_where_it_may_go(): void
    {
        [$child] = $this->childWithRun();

        $guard = $this->app->make(FolderGuard::class);
        $named = $guard->foldersNamedTo($child->actorId());
        $reach = $guard->reachDataOf($child->actorId(), $named)->get();

        $this->assertSame(self::FOLDER, $reach->folder);
        $this->assertSame('/Users/ada', $reach->home);
        $this->assertContains('/Users/ada/.npm', $reach->openFolders);
        $this->assertSame($named, $reach->namedFolders);
        $this->assertTrue(array_any($named, FolderReach::contains(?, '/Users/ada/plans/day.md')));
        $this->assertTrue($guard->reachDataOf($this->terminalAgent()->actorId(), [])->isEmpty());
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

        $this->assertTrue($this->isRefused($heldPart, 'touch /Users/ada/notes.md'));
        $this->assertFalse($this->isRefused($freePart, 'touch /Users/ada/notes.md'));
    }

    #[TestWith(['cat %s'])]
    #[TestWith(['for f in %s; do cat $f; done'])]
    #[TestWith(['F=%s; head -3 $F > /tmp/found.txt'])]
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
        $this->assertTrue($this->isRefused($child, 'for f in /Users/ada/plans/day.md; do rm $f; done'));
        $this->assertTrue($this->isRefused($child, 'cat /Users/ada/plans/day.md > /Users/ada/plans/copy.md'));
    }

    #[TestWith([ToolType::Write, '../../notes.md'])]
    #[TestWith([ToolType::Write, '/Users/ada/notes.md'])]
    #[TestWith([ToolType::Write, '/Users/ada/plans/day.md'])]
    #[TestWith([ToolType::Write, '/Users/ada/project/app/User.php'])]
    public function test_a_file_tool_of_a_child_writes_only_in_its_copy(ToolType $type, string $path): void
    {
        [$child] = $this->childWithRun();

        $this->assertTrue($this->isFileRefused($child, $type, $path));
        $this->assertFalse($this->isFileRefused($this->terminalAgent(), $type, $path));
    }

    #[TestWith([ToolType::Read, 'app'])]
    #[TestWith([ToolType::Read, '../../notes.md'])]
    #[TestWith([ToolType::Write, '/tmp/found.txt'])]
    #[TestWith([ToolType::Read, '/Users/ada/notes.md'])]
    #[TestWith([ToolType::Read, '/Users/ada/plans/day.md'])]
    #[TestWith([ToolType::Read, self::FOLDER.'/app/User.php'])]
    #[TestWith([ToolType::Write, self::FOLDER.'/app/User.php'])]
    public function test_a_file_tool_opens_its_copy_and_reads_outside_it(ToolType $type, string $path): void
    {
        [$child] = $this->childWithRun();

        $this->assertFalse($this->isFileRefused($child, $type, $path));
    }

    public function test_a_child_works_in_its_own_copy_and_not_in_another_wherever_the_setting_puts_them(): void
    {
        config(['journal.copies_folder' => '.copies']);

        $folder = '/Users/ada/.copies/ada-builder/project';

        [$child] = $this->childWithRun($folder);

        $isRefused = fn (string $path): bool => $this->isFileRefused(
            $child,
            ToolType::Write,
            $path,
            "{$folder}/domain",
        );

        $this->assertFalse($isRefused("{$folder}/app/User.php"));
        $this->assertTrue($isRefused('/Users/ada/.copies/bert-builder/project/app/User.php'));
    }

    public function test_a_tool_that_stands_outside_keeps_the_folder_of_its_agent(): void
    {
        [$child] = $this->childWithRun();

        $this->assertTrue($this->isFileRefused($child, ToolType::Write, 'notes.md', '/Users/ada'));
        $this->assertTrue($this->isFileRefused($child, ToolType::Read, '.ssh/config', '/Users/ada'));
        $this->assertFalse($this->isFileRefused($child, ToolType::Read, 'README.md', '/Users/ada'));
    }

    public function test_a_search_tool_goes_through_no_folder_outside(): void
    {
        [$child] = $this->childWithRun();

        $guard = $this->app->make(FolderGuard::class);

        $isRefused = fn (string $path): bool => $guard->fileRefusalOf($child->actorId(), $this->searchIn($path))
            ->isDefined();

        $this->assertTrue($isRefused('/Users/ada/other'));
        $this->assertFalse($isRefused('/Users/ada/other/README.md'));
        $this->assertFalse($isRefused(self::FOLDER));
    }

    public function test_a_file_tool_reads_a_skill_of_its_own_run_and_never_its_token(): void
    {
        [$child, $runId] = $this->childWithRun();

        $folder = '/Users/ada/project/.journal/localhost/chats/'.strtolower($runId);

        $this->assertFalse($this->isFileRefused($child, ToolType::Read, "{$folder}/skills/plans/SKILL.md"));
        $this->assertFalse($this->isRefused($child, "sed -n '1,240p' {$folder}/skills/plans/SKILL.md"));
        $this->assertTrue($this->isFileRefused($child, ToolType::Read, "{$folder}/token"));
    }

    public function test_it_reads_the_skills_the_journal_gave_its_session_and_nothing_beside_them(): void
    {
        [$child, $runId] = $this->childWithRun();

        $server = '/Users/ada/project/.journal/localhost';
        $session = "{$server}/session-folders/".strtolower($runId);
        $skill = "{$session}/skills/inertia/SKILL.md";

        $this->assertFalse($this->isRefused($child, "cat {$skill}"));
        $this->assertFalse($this->isRefused($child, "sed -n '1,240p' {$skill}"));
        $this->assertFalse($this->isRefused($child, "cat {$session}/skills/inertia/references/data-and-props.md"));
        $this->assertFalse($this->isFileRefused($child, ToolType::Read, $skill));

        $this->assertTrue($this->isRefused($child, "touch {$skill}"));
        $this->assertTrue($this->isRefused($child, "sed -i 's/a/b/' {$skill}"));
        $this->assertTrue($this->isFileRefused($child, ToolType::Write, $skill));
        $this->assertTrue($this->isRefused($child, "cat {$session}/CLAUDE.md"));
        $this->assertTrue($this->isRefused($child, "cat {$session}/skills-other/SKILL.md"));
        $this->assertTrue($this->isRefused($child, "cat {$session}/skills/../CLAUDE.md"));
        $this->assertTrue($this->isRefused($child, "cat {$session}/skills/inertia/.env"));
        $this->assertTrue($this->isRefused($child, "cat {$server}/session-folders/".str_repeat('0', 26).'/skills/a'));
    }

    #[TestWith(['cat ~/.ssh/id_rsa; ls *(N)'])]
    public function test_a_line_that_cannot_be_read_is_refused(string $command): void
    {
        [$child] = $this->childWithRun();
        $deep = str_repeat('( ', 33).'ls'.str_repeat(' )', 33);

        $this->assertTrue($this->isRefused($child, $command));
        $this->assertTrue($this->isRefused($child, $deep));
        $this->assertFalse($this->isRefused($this->terminalAgent(), $command));
    }

    public function test_a_line_that_works_out_to_too_much_is_refused(): void
    {
        [$child] = $this->childWithRun();
        $doubled = 'a=xxxxxxxx; '.str_repeat('a=$a$a; ', 40).'cat $a';

        $call = new HookCall('PreToolUse', ['cwd' => self::FOLDER], ToolType::Shell);
        $line = $this->app->make(ShellLineReader::class)->read($doubled);
        $refusal = $this->app->make(FolderGuard::class)->refusalOf($child->actorId(), $call, $line);

        $this->assertSame(__('agents.prompts.too_much_to_check'), $refusal->get());
    }

    public function test_a_call_that_names_very_many_files_is_refused(): void
    {
        [$child] = $this->childWithRun();

        $filePaths = array_map(static fn (int $place): string => self::FOLDER."/src/{$place}", range(1, 1001));
        $call = new HookCall('PreToolUse', ['cwd' => self::FOLDER], ToolType::Write, filePaths: $filePaths);

        $guard = $this->app->make(FolderGuard::class);

        $this->assertSame(__('agents.prompts.too_much_to_check'), $guard->fileRefusalOf($child->actorId(), $call)->get());
    }

    /**
     * A search of the contents of the files in the path, from the copy of the project.
     */
    private function searchIn(string $path): HookCall
    {
        $payload = ['cwd' => self::FOLDER];

        return new HookCall('PreToolUse', $payload, ToolType::Read, toolName: new Some('Grep'), filePaths: [$path]);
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
