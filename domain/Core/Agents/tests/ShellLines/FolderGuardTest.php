<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\ShellLines;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use Domain\Core\Agents\Commands\AssignSubagent\AssignSubagentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\ShellLines\FolderGuard;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(FolderGuard::class)]
final class FolderGuardTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The copy of the project the subagent works in.
     */
    private const string FOLDER = '/Users/ada/.local/share/journal/worktrees/ada-builder/project';

    #[TestWith(['cat /Users/ada/notes.md'])]
    #[TestWith(['V=/Users/ada; cat $V/notes.md'])]
    #[TestWith(['for f in ~/notes.md; do cat $f; done'])]
    public function test_a_subagent_on_the_users_machine_stays_in_its_copy(string $command): void
    {
        [$subagent] = $this->subagentWithRun();

        $this->assertTrue($this->isRefused($subagent, $command));
        $this->assertFalse($this->isRefused($this->terminalAgent(), $command));
    }

    #[TestWith(['cat %s'])]
    #[TestWith(['F=%s; head -3 $F > /tmp/found.txt'])]
    #[TestWith(['for f in %s; do cat $f; done'])]
    public function test_a_subagent_reads_what_its_own_run_saved_and_not_what_another_saved(string $command): void
    {
        [$subagent, $runId] = $this->subagentWithRun();

        $this->assertFalse($this->isRefused($subagent, sprintf($command, self::outputOf($runId))));
        $this->assertTrue($this->isRefused($subagent, sprintf($command, self::outputOf((string) Str::ulid()))));
    }

    public function test_a_loop_reads_what_the_brief_names(): void
    {
        [$subagent] = $this->subagentWithRun();

        $this->assertFalse($this->isRefused($subagent, 'for f in /Users/ada/plans/day.md; do cat $f; done'));
        $this->assertTrue($this->isRefused($subagent, 'cat /Users/ada/plans/day.md > /Users/ada/plans/copy.md'));
    }

    /**
     * A subagent on the user's machine whose brief names a folder, with the id of its run.
     *
     * @return array{Actor, string}
     */
    private function subagentWithRun(): array
    {
        $parent = $this->terminalAgent();
        $subagent = $this->terminalAgent();
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Plans', members: [$parent, $subagent]);

        $digest = hash('sha256', $subagent->id);
        $data = AssignmentReceiptData::new(InboxSubject::of('7'), $digest, $digest);
        $work = 'Read /Users/ada/plans.';

        $this->asActor($parent, fn () => $this->dispatch(
            new AssignSubagentCommand($parent->id, $subagent->id, $inbox->id, $work, $data),
        ));

        $this->dispatch(new CreateDriverRunCommand(
            $subagent->actorId(),
            $inbox->id,
            DriverRun::hashOf('token'),
            $subagent->driver,
        ));

        return [$subagent, DriverRun::query()->where('actor_id', $subagent->actorId())->sole()->id];
    }

    /**
     * Whether the guard refuses the command in the copy of the project.
     */
    private function isRefused(Actor $agent, string $command): bool
    {
        $call = new HookCall('PreToolUse', ['cwd' => self::FOLDER], ToolType::Shell);
        $line = $this->app->make(ShellLineReader::class)->read($command, ShellDialect::Bash);

        return $this->app->make(FolderGuard::class)->refusalOf($agent->actorId(), $call, $line)->isDefined();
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
