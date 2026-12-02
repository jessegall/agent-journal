<?php

declare(strict_types=1);

namespace Tests\Machinery\Processes;

use App\Access\Contracts\ShellAdmission;
use App\Access\Values\Admission;
use App\CommandRules\Enums\AdmissionRefusalCode;
use App\Models\Runs\ProcessRun;
use App\Models\Sessions\SessionPolicy;
use App\Processes\Enums\ShellDialect;
use App\Sessions\Values\StartPolicy;
use App\Values\AdmissionRefusal;
use App\Values\ExecutionContext;
use PhpOption\None;
use Tests\Fixtures\Agents\TestStart;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A request key admits once for its actor: a replay answers the same run only for the same call, the admitted plan
 * is sealed by the digest of the whole plan, and a run starts when its first part spawns, not when it is claimed.
 */
#[TestsMachinery(ShellAdmission::class)]
final class AdmissionClaimTest extends TestCase
{
    use RefreshHookDatabase;

    private TestStart $start;

    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.processes.runner' => true]);
        $this->start = $this->journal->signedStart('Test agent');
        $this->start->startRequest($this->app);
    }

    public function test_a_line_for_an_agents_own_container_is_refused_whole_for_a_node_it_cannot_supervise(): void
    {
        SessionPolicy::query()->where('session_id', $this->start->session->id)->delete();
        SessionPolicy::create($this->start->session, None::create(), StartPolicy::mainInContainer('journal-agent-claude'));

        $refusals = array_map(
            fn (string $line) => $this->admit($line, base_path(), "key-{$line}")->decision,
            ['cat composer.json | head -n 1', 'sleep 1 & cat composer.json', "cat <<EOF\nhello\nEOF"],
        );

        $this->assertSame(
            [AdmissionRefusalCode::SyntaxUnsupported, AdmissionRefusalCode::SyntaxUnsupported, AdmissionRefusalCode::SyntaxUnsupported],
            array_map(fn (AdmissionRefusal $refusal) => $refusal->code, $refusals),
        );
        $this->assertSame(0, ProcessRun::query()->count());
    }

    public function test_the_same_call_with_the_same_key_answers_the_same_run(): void
    {
        $first = $this->admit('cat composer.json', base_path(), 'key-1');
        $again = $this->admit('cat composer.json', base_path(), 'key-1');

        $this->assertSame([$first->runId(), 1], [$again->runId(), ProcessRun::query()->count()]);
    }

    public function test_the_same_key_in_another_folder_is_refused_as_another_call(): void
    {
        $this->admit('cat composer.json', base_path(), 'key-1');

        $this->assertInstanceOf(
            AdmissionRefusal::class,
            $this->admit('cat composer.json', base_path('app'), 'key-1')->decision,
        );
    }

    public function test_the_stored_digest_seals_the_whole_plan(): void
    {
        $run = ProcessRun::query()->findOrFail($this->admit('cat composer.json', base_path(), 'key-1')->runId());

        $this->assertSame($run->plan->canonicalDigest(), $run->plan_digest);
        $this->assertNotSame($run->plan->treeDigest, $run->plan_digest);
    }

    public function test_a_claimed_run_has_not_started_until_its_first_part_spawns(): void
    {
        $run = ProcessRun::query()->findOrFail($this->admit('cat composer.json', base_path(), 'key-1')->runId());
        $run->consumeFor('runner-key', (string) config('app.key'));
        $claimed = $run->fresh()?->started_at;
        $run->recordSpawn();

        $this->assertSame([null, true], [$claimed, $run->fresh()?->started_at !== null]);
    }

    public function test_a_command_that_can_outlast_its_wait_needs_room_the_disk_reports(): void
    {
        // A root under a file can never be made, so the disk cannot say how much room it has.
        config(['filesystems.disks.process-output.root' => base_path('composer.json/output')]);

        $this->assertSame(
            [true, false],
            [
                $this->admit('php artisan test', base_path(), 'timed')->decision instanceof AdmissionRefusal,
                $this->admit('cat composer.json', base_path(), 'foreground')->decision instanceof AdmissionRefusal,
            ],
        );
    }

    private function admit(string $line, string $folder, string $key): Admission
    {
        return $this->app->make(ShellAdmission::class)->admit(
            $line,
            ShellDialect::Bash,
            ExecutionContext::inFolder($folder),
            $key,
        );
    }
}
